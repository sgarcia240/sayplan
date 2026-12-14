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
}