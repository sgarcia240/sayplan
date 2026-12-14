<?php

namespace App\Http\Controllers;

use App\Models\Entry;
use App\Services\GoogleCalendarService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class EntryController extends Controller
{
    public function destroy(Request $request, Entry $entry, GoogleCalendarService $googleSync): JsonResponse
    {
        abort_unless(
            $entry->calendar->members()->where('user_id', $request->user()->id)->exists(),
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
        $entry->calendar->members()->where('user_id', $request->user()->id)->exists(),
        403
    );

    $validated = $request->validate([
        'title' => ['required', 'string', 'max:255'],
        'starts_at' => ['nullable', 'date'],
        'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        'location' => ['nullable', 'string', 'max:255'],
        'content' => ['nullable', 'string'],
        'is_all_day' => ['boolean'],
    ]);

    $entry->update([
        'title' => $validated['title'],
        'starts_at' => ! empty($validated['starts_at'])
            ? \Carbon\Carbon::parse($validated['starts_at'])->timezone(config('app.timezone'))
            : null,
        'ends_at' => ! empty($validated['ends_at'])
            ? \Carbon\Carbon::parse($validated['ends_at'])->timezone(config('app.timezone'))
            : null,
        'location' => $validated['location'] ?? null,
        'content' => $validated['content'] ?? null,
        'is_all_day' => $validated['is_all_day'] ?? false,
    ]);

    $freshEntry = $entry->fresh();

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