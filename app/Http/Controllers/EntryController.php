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

    $entry->update($validated);

    if ($entry->external_event_id && $entry->external_provider === 'google') {
        $googleSync->updateEntryInConnectedMembers($entry->fresh());
    } elseif ($entry->type === 'event' && $entry->starts_at) {
        // Si antes no tenía fecha/ID en Google y ahora sí, lo crea
        $googleSync->pushEntryToConnectedMembers($entry->fresh());
    }

    return response()->json([
        'updated' => true,
        'entry' => $entry->fresh(),
    ]);
}
}