<?php

namespace App\Http\Controllers;

use App\Models\Entry;
use App\Services\GoogleCalendarService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EntryController extends Controller
{
    public function destroy(Request $request, Entry $entry, GoogleCalendarService $googleSync): JsonResponse
    {
        // Verificar que el usuario pertenece al calendario de esa entrada
        abort_unless(
            $entry->calendar->members()->where('user_id', $request->user()->id)->exists(),
            403
        );

        $googleSync->deleteEntryFromConnectedMembers($entry);
        $entry->delete();

        return response()->json(['deleted' => true]);
    }
}
