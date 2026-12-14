<?php

namespace App\Http\Controllers;

use App\Models\Entry;
use App\Services\GoogleCalendarService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EntryController extends Controller
{
    public function destroy(Request $request, Entry $entry): JsonResponse
    {
        abort_unless(
            $entry->calendar->members()->where('user_id', $request->user()->id)->exists(),
            403
        );

        // Clonamos los datos en memoria antes de borrar de la BD
        $entrySnapshot = $entry->replicate();
        $entrySnapshot->id = $entry->id;

        $entry->delete();

        // Ejecuta el borrado en Google justo después de responder al navegador
        dispatch(function () use ($entrySnapshot) {
            app(GoogleCalendarService::class)->deleteEntryFromConnectedMembers($entrySnapshot);
        })->afterResponse();

        return response()->json(['deleted' => true]);
    }
}
