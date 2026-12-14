<?php

namespace App\Http\Controllers;

use App\Models\Calendar;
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

        $data = $processor->processAudio(
            $request->file('audio'),
            $tz
        );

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
            if (($data['type'] ?? '') === 'task' && ! empty($data['items'])) {
                foreach ($data['items'] as $index => $itemText) {
                    $entry->items()->create([
                        'text' => $itemText,
                        'position' => $index,
                    ]);
                }
            }

            return $entry->load(['items', 'author', 'media', 'comments']);
        });

        // Sincronizar con Google Calendar sin romper la respuesta si Google falla
        try {
            $entryId = $entry->id;
        dispatch(function () use ($entryId) {
            $freshEntry = \App\Models\Entry::find($entryId);
            if ($freshEntry) {
                app(\App\Services\GoogleCalendarService::class)->pushEntryToConnectedMembers($freshEntry);
            }
        })->afterResponse();
        } catch (Throwable $e) {
            Log::error('Error sincronizando entrada con Google Calendar: ' . $e->getMessage(), [
                'entry_id' => $entry->id,
                'calendar_id' => $calendar->id,
            ]);
        }

        return response()->json([
            'message' => 'Entrada creada por voz',
            'entry' => $entry,
        ], 201);
    }
}