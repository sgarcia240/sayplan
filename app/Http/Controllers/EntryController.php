<?php

namespace App\Http\Controllers;

use App\Models\Calendar;
use App\Models\Entry;
use App\Services\GoogleCalendarService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class EntryController extends Controller
{
    public function store(Request $request, Calendar $calendar, GoogleCalendarService $googleSync): JsonResponse
    {
        abort_unless(
            $calendar->members()->where('user_id', $request->user()->id)->exists()
            || (int) $calendar->owner_id === (int) $request->user()->id,
            403
        );

        $validated = $request->validate([
            'type'       => ['required', 'in:event,note,list'],
            'title'      => ['required', 'string', 'max:255'],
            'starts_at'  => ['nullable', 'date'],
            'ends_at'    => ['nullable', 'date', 'after_or_equal:starts_at'],
            'location'   => ['nullable', 'string', 'max:255'],
            'content'    => ['nullable', 'string', 'max:5000'],
            'is_all_day' => ['boolean'],
            'items'      => ['nullable', 'array'],
            'items.*'    => ['nullable', 'string', 'max:255'],
        ]);

        $isEvent = $validated['type'] === 'event';

        $entry = $calendar->entries()->create([
            'user_id'    => $request->user()->id,
            'type'       => $validated['type'],
            'title'      => $validated['title'],
            'starts_at'  => $isEvent && !empty($validated['starts_at'])
                ? Carbon::parse($validated['starts_at'])->timezone(config('app.timezone'))
                : null,
            'ends_at'    => $isEvent && !empty($validated['ends_at'])
                ? Carbon::parse($validated['ends_at'])->timezone(config('app.timezone'))
                : null,
            'location'   => $isEvent ? ($validated['location'] ?? null) : null,
            'content'    => $validated['content'] ?? null,
            'is_all_day' => $isEvent ? (bool) ($validated['is_all_day'] ?? false) : false,
        ]);

        if ($validated['type'] === 'list' && !empty($validated['items'])) {
            $position = 0;
            foreach ($validated['items'] as $text) {
                $trimmed = trim((string) $text);
                if ($trimmed !== '') {
                    $entry->items()->create([
                        'text'     => $trimmed,
                        'is_done'  => false,
                        'position' => $position++,
                    ]);
                }
            }
        }

        $freshEntry = $entry->fresh(['items', 'comments', 'media']);

        if ($freshEntry->type === 'event' && $freshEntry->starts_at) {
            $googleSync->pushEntryToConnectedMembers($freshEntry);
            $freshEntry = $freshEntry->fresh(['items', 'comments', 'media']);
        }

        return response()->json([
            'created' => true,
            'entry'   => $freshEntry,
        ], 201);
    }

    public function destroy(Request $request, Entry $entry, GoogleCalendarService $googleSync): JsonResponse
    {
        abort_unless(
            $entry->calendar->members()->where('user_id', $request->user()->id)->exists()
            || (int) $entry->calendar->owner_id === (int) $request->user()->id,
            403
        );

        Log::info('DELETE Entry recibido', [
            'id' => $entry->id,
            'external_event_id' => $entry->external_event_id,
            'external_provider' => $entry->external_provider,
        ]);

        $googleSync->deleteEntryFromConnectedMembers($entry);
        $entry->delete();

        return response()->json(['deleted' => true]);
    }

    public function update(Request $request, Entry $entry, GoogleCalendarService $googleSync): JsonResponse
    {
        abort_unless(
            $entry->calendar->members()->where('user_id', $request->user()->id)->exists()
            || (int) $entry->calendar->owner_id === (int) $request->user()->id,
            403
        );

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'location' => ['nullable', 'string', 'max:255'],
            'content' => ['nullable', 'string', 'max:5000'],
            'is_all_day' => ['boolean'],
        ]);

        $entry->update([
            'title' => $validated['title'],
            'starts_at' => ! empty($validated['starts_at'])
                ? Carbon::parse($validated['starts_at'])->timezone(config('app.timezone'))
                : null,
            'ends_at' => ! empty($validated['ends_at'])
                ? Carbon::parse($validated['ends_at'])->timezone(config('app.timezone'))
                : null,
            'location' => $validated['location'] ?? null,
            'content' => $validated['content'] ?? null,
            'is_all_day' => $validated['is_all_day'] ?? false,
        ]);

        $freshEntry = $entry->fresh(['items', 'comments', 'media']);

        if ($freshEntry->external_event_id && $freshEntry->external_provider === 'google') {
            $googleSync->updateEntryInConnectedMembers($freshEntry);
        } elseif ($freshEntry->type === 'event' && $freshEntry->starts_at) {
            $googleSync->pushEntryToConnectedMembers($freshEntry);
        }

        return response()->json([
            'updated' => true,
            'entry' => $freshEntry,
        ]);
    }
}