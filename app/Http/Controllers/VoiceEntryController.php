<?php

namespace App\Http\Controllers;

use App\Models\Calendar;
use App\Models\Entry;
use App\Services\GoogleCalendarService;
use App\Services\VoiceProcessorService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class VoiceEntryController extends Controller
{
    public function store(
        Request $request,
        Calendar $calendar,
        VoiceProcessorService $processor,
        GoogleCalendarService $googleSync
    ): JsonResponse {
        $request->validate([
            'audio' => ['required', 'file', 'max:10240'], // Máx 10MB
            'timezone' => ['nullable', 'string'],
        ]);

        // Verificar que el usuario pertenece al calendario compartido
        abort_unless(
            $calendar->members()->where('user_id', $request->user()->id)->exists(),
            403
        );

        $tz = $request->input('timezone', 'Europe/Madrid');

        // 1. Contexto único de eventos, tareas/listas y notas recientes para que Gemini detecte edición o borrado
        $existingEntries = $calendar->entries()
            ->with('items:id,entry_id,text')
            ->where(function ($q) {
                $q->where('type', '!=', 'event')
                  ->orWhere('starts_at', '>=', now()->subDay())
                  ->orWhereNull('starts_at');
            })
            ->orderByRaw("CASE WHEN type = 'task' THEN 0 ELSE 1 END")
            ->latest('updated_at')
            ->limit(25)
            ->get(['id', 'type', 'title', 'starts_at', 'ends_at', 'location', 'is_all_day'])
            ->map(fn ($e) => [
                'id' => $e->id,
                'type' => $e->type,
                'title' => $e->title,
                'starts_at' => $e->starts_at?->timezone($tz)->format('Y-m-d H:i'),
                'ends_at' => $e->ends_at?->timezone($tz)->format('Y-m-d H:i'),
                'location' => $e->location,
                'is_all_day' => (bool) $e->is_all_day,
                'items' => $e->type === 'task' ? $e->items->pluck('text')->values()->all() : [],
            ])
            ->values()
            ->all();

        // 2. Única llamada a Gemini con todo el contexto
        $data = $processor->processAudio(
            $request->file('audio'),
            $tz,
            $existingEntries
        );

        $action = $data['action'] ?? 'create';
        $targetId = $data['target_entry_id'] ?? null;

        // 3. RAMA DE BORRADO POR VOZ INDIVIDUAL O MÚLTIPLE (action === 'delete')
        if ($action === 'delete') {
            $targetIds = collect($data['target_entry_ids'] ?? [])
                ->when(! empty($targetId), fn ($c) => $c->prepend($targetId))
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values();

            $rawText = mb_strtolower($data['raw_transcription'] ?? '');

            // Respaldo para borrados masivos globales ("borra todos los eventos", "borra todas las notas", "borra todo")
            $entriesQuery = $calendar->entries();

            if (preg_match('/\b(todos los eventos|todas las citas|toda la agenda)\b/u', $rawText)) {
                $entries = $entriesQuery->where('type', 'event')->get();
            } elseif (preg_match('/\b(todas las notas|todas las listas)\b/u', $rawText)) {
                $entries = $entriesQuery->whereIn('type', ['note', 'task'])->get();
            } elseif (preg_match('/\b(borra todo|elimina todo|vac[ií]a el calendario)\b/u', $rawText)) {
                $entries = $entriesQuery->get();
            } elseif ($targetIds->isNotEmpty()) {
                $entries = $entriesQuery->whereIn('id', $targetIds)->get();
            } else {
                $entries = collect();
            }

            if ($entries->isNotEmpty()) {
                $deletedIds = [];
                $firstTitle = $entries->first()->title;

                foreach ($entries as $entry) {
                    $deletedIds[] = $entry->id;

                    try {
                        if ($entry->external_event_id && $entry->external_provider === 'google') {
                            $googleSync->deleteEntryFromConnectedMembers($entry);
                        }
                    } catch (Throwable $e) {
                        Log::error('Error eliminando evento en Google Calendar: ' . $e->getMessage(), [
                            'entry_id' => $entry->id,
                            'calendar_id' => $calendar->id,
                        ]);
                    }

                    $entry->delete();
                }

                $count = count($deletedIds);
                $spoken = $count === 1
                    ? "He eliminado {$firstTitle}."
                    : "Se han eliminado {$count} entradas.";

                return response()->json([
                    'action' => 'deleted',
                    'message' => $count > 1
                        ? "{$count} entradas eliminadas por voz"
                        : 'Entrada eliminada por voz',
                    'spoken_message' => $spoken,
                    'deleted_entry_id' => $deletedIds[0],
                    'deleted_entry_ids' => $deletedIds,
                ], 200);
            }

            return response()->json([
                'action' => 'not_found',
                'message' => 'No encontré ninguna entrada que coincida para eliminar.',
                'spoken_message' => 'Atención. No he encontrado ninguna entrada con ese nombre para eliminar.',
                'conflict' => true,
            ], 200);
        }

        // 4. RAMA DE EDICIÓN / AÑADIR ÍTEMS POR VOZ (action === 'update')
        if ($action === 'update' && ! empty($targetId)) {
            $entry = $calendar->entries()->find($targetId);

            if ($entry) {
                $startsAt = ! empty($data['starts_at'])
                    ? Carbon::parse($data['starts_at'], $tz)
                    : $entry->starts_at;

                $endsAt = array_key_exists('ends_at', $data)
                    ? (! empty($data['ends_at']) ? Carbon::parse($data['ends_at'], $tz) : null)
                    : $entry->ends_at;

                $entry->update([
                    'title' => $data['title'] ?? $entry->title,
                    'content' => $data['content'] ?? $entry->content,
                    'raw_transcription' => $data['raw_transcription'] ?? $entry->raw_transcription,
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
                    'is_all_day' => $data['is_all_day'] ?? $entry->is_all_day,
                    'location' => array_key_exists('location', $data) ? $data['location'] : $entry->location,
                ]);

                // Si es una lista y se dictaron nuevos elementos, los añadimos al final sin duplicar la lista
                if ($entry->type === 'task' && ! empty($data['items']) && is_array($data['items'])) {
                    $nextPosition = ($entry->items()->max('position') ?? -1) + 1;
                    foreach ($data['items'] as $offset => $itemText) {
                        $cleanText = trim((string) $itemText);
                        if ($cleanText !== '') {
                            $entry->items()->create([
                                'text' => $cleanText,
                                'position' => $nextPosition + $offset,
                            ]);
                        }
                    }
                }
                // Si es una lista y se dictaron elementos para quitar, los eliminamos por coincidencia
                if ($entry->type === 'task' && ! empty($data['remove_items']) && is_array($data['remove_items'])) {
                    foreach ($data['remove_items'] as $removeText) {
                        $cleanRemove = mb_strtolower(trim((string) $removeText));
                        if ($cleanRemove !== '') {
                            $entry->items()
                                ->get()
                                ->filter(fn ($item) => str_contains(mb_strtolower($item->text), $cleanRemove) || str_contains($cleanRemove, mb_strtolower($item->text)))
                                ->each(fn ($item) => $item->delete());
                        }
                    }
                }
                // Si se dictó un comentario para esta lista, tarea o evento, lo guardamos
                if (! empty($data['comment'])) {
                    $cleanComment = trim((string) $data['comment']);
                    if ($cleanComment !== '') {
                        $entry->comments()->create([
                            'user_id' => $request->user()->id,
                            'body' => $cleanComment,
                        ]);
                    }
                }

                try {
                    if ($entry->external_event_id && $entry->external_provider === 'google') {
                        $googleSync->updateEntryInConnectedMembers($entry->fresh());
                    } elseif ($entry->type === 'event' && $entry->starts_at) {
                        $googleSync->pushEntryToConnectedMembers($entry->fresh());
                    }
                } catch (Throwable $e) {
                    Log::error('Error sincronizando actualización con Google Calendar: ' . $e->getMessage(), [
                        'entry_id' => $entry->id,
                        'calendar_id' => $calendar->id,
                    ]);
                }

                $freshEntry = $entry->fresh(['items', 'author', 'media', 'comments.author']);
                $conflictWarning = $this->detectScheduleConflict($calendar, $freshEntry, $tz);
                $baseSpeech = "He actualizado {$freshEntry->title}.";

                return response()->json([
                    'action' => 'updated',
                    'message' => 'Entrada actualizada por voz',
                    'conflict' => (bool) $conflictWarning,
                    'conflict_message' => $conflictWarning,
                    'spoken_message' => $conflictWarning ? "{$baseSpeech} {$conflictWarning}" : $baseSpeech,
                    'entry' => $freshEntry,
                ], 200);
            }
        }

        // 5. RAMA DE CREACIÓN POR VOZ (action === 'create')
        $startsAt = ! empty($data['starts_at'])
            ? Carbon::parse($data['starts_at'], $tz)
            : null;

        $endsAt = ! empty($data['ends_at'])
            ? Carbon::parse($data['ends_at'], $tz)
            : null;

        $entry = DB::transaction(function () use ($request, $calendar, $data, $startsAt, $endsAt) {
            $entry = $calendar->entries()->create([
                'user_id' => $request->user()->id,
                'type' => $data['type'] ?? 'note',
                'title' => $data['title'] ?? 'Nota de voz',
                'content' => $data['content'] ?? null,
                'raw_transcription' => $data['raw_transcription'] ?? '',
                'source' => 'voice',
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'is_all_day' => $data['is_all_day'] ?? false,
                'location' => $data['location'] ?? null,
            ]);

            // Si es una lista (ej. compra), guardamos cada ítem marcable
            if (($data['type'] ?? '') === 'task' && ! empty($data['items']) && is_array($data['items'])) {
                foreach ($data['items'] as $index => $itemText) {
                    $cleanText = trim((string) $itemText);
                    if ($cleanText !== '') {
                        $entry->items()->create([
                            'text' => $cleanText,
                            'position' => $index,
                        ]);
                    }
                }
            }

            return $entry->load(['items', 'author', 'media', 'comments']);
        });

        // Sincronizar de forma síncrona con Google Calendar sin romper la respuesta si Google falla
        try {
            $googleSync->pushEntryToConnectedMembers($entry);
        } catch (Throwable $e) {
            Log::error('Error sincronizando entrada con Google Calendar: ' . $e->getMessage(), [
                'entry_id' => $entry->id,
                'calendar_id' => $calendar->id,
            ]);
        }

        $conflictWarning = $this->detectScheduleConflict($calendar, $entry, $tz);
        $baseSpeech = $this->buildCreatedSpeech($entry, $tz);

        return response()->json([
            'action' => 'created',
            'message' => 'Entrada creada por voz',
            'conflict' => (bool) $conflictWarning,
            'conflict_message' => $conflictWarning,
            'spoken_message' => $conflictWarning ? "{$baseSpeech} {$conflictWarning}" : $baseSpeech,
            'entry' => $entry,
        ], 201);
    }

    private function detectScheduleConflict(Calendar $calendar, Entry $entry, string $tz): ?string
    {
        if ($entry->type !== 'event' || ! $entry->starts_at || $entry->is_all_day) {
            return null;
        }

        $windowStart = $entry->starts_at->copy()->subMinutes(59);
        $windowEnd = $entry->starts_at->copy()->addMinutes(59);

        $conflict = $calendar->entries()
            ->where('id', '!=', $entry->id)
            ->where('type', 'event')
            ->where('is_all_day', false)
            ->whereBetween('starts_at', [$windowStart, $windowEnd])
            ->first();

        if (! $conflict) {
            return null;
        }

        $hora = $conflict->starts_at->timezone($tz)->format('H:i');

        return "Atención, ya tienes {$conflict->title} a las {$hora}.";
    }

    private function buildCreatedSpeech(Entry $entry, string $tz): string
    {
        if ($entry->type === 'event') {
            if (! $entry->starts_at) {
                return "Evento {$entry->title} guardado.";
            }

            $localStart = $entry->starts_at->timezone($tz);
            $fecha = $localStart->locale('es')->isoFormat('D [de] MMMM');

            if ($entry->is_all_day) {
                return "Evento {$entry->title} guardado para el {$fecha}.";
            }

            return "Evento {$entry->title} guardado para el {$fecha} a las " . $localStart->format('H:i') . '.';
        }

        if ($entry->type === 'task') {
            return "Lista {$entry->title} guardada.";
        }

        return "Nota {$entry->title} guardada.";
    }
}