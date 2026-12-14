<?php

namespace App\Http\Controllers;

use App\Models\Calendar;
use App\Models\CalendarConnection;
use App\Services\GoogleCalendarService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CalendarSyncController extends Controller
{
    public function feed(string $token): Response
    {
        $calendar = Calendar::where('ical_token', $token)->firstOrFail();

        $events = $calendar->entries()
            ->where('type', 'event')
            ->whereNotNull('starts_at')
            ->get();

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//SayPlan//Calendario Compartido//ES',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:' . $this->escapeIcal($calendar->name . ' (SayPlan)'),
            'X-WR-TIMEZONE:Europe/Madrid',
        ];

        foreach ($events as $event) {
            $start = $event->starts_at->utc()->format('Ymd\THis\Z');
            $end = ($event->ends_at ?? $event->starts_at->copy()->addHour())->utc()->format('Ymd\THis\Z');
            $stamp = $event->updated_at->utc()->format('Ymd\THis\Z');

            $lines[] = 'BEGIN:VEVENT';
            $lines[] = "UID:sayplan-entry-{$event->id}@sayplan.app";
            $lines[] = "DTSTAMP:{$stamp}";
            $lines[] = "DTSTART:{$start}";
            $lines[] = "DTEND:{$end}";
            $lines[] = 'SUMMARY:' . $this->escapeIcal($event->title);

            if ($event->location) {
                $lines[] = 'LOCATION:' . $this->escapeIcal($event->location);
            }

            $description = trim(($event->content ?? '') . ($event->raw_transcription ? "\nDictado: \"{$event->raw_transcription}\"" : ''));
            if ($description !== '') {
                $lines[] = 'DESCRIPTION:' . $this->escapeIcal($description);
            }

            $lines[] = 'END:VEVENT';
        }

        $lines[] = 'END:VCALENDAR';

        return response(implode("\r\n", $lines), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'inline; filename="sayplan.ics"',
        ]);
    }

    private function escapeIcal(string $text): string
    {
        return str_replace(
            ["\\", ";", ",", "\r\n", "\n"],
            ["\\\\", "\;", "\,", "\\n", "\\n"],
            $text
        );
    }

    public function redirectToGoogle(Request $request, Calendar $calendar, GoogleCalendarService $googleService): RedirectResponse
    {
        abort_unless($calendar->members()->where('user_id', $request->user()->id)->exists(), 403);

        session(['google_sync_calendar_id' => $calendar->id]);

        return redirect()->away($googleService->getClient()->createAuthUrl());
    }

    public function handleGoogleCallback(Request $request, GoogleCalendarService $googleService): RedirectResponse
    {
        $calendarId = session()->pull('google_sync_calendar_id');
        if (! $calendarId || ! $request->has('code')) {
            return redirect()->route('dashboard')->withErrors(['google' => 'No se pudo completar la conexión con Google.']);
        }

        $client = $googleService->getClient();
        $token = $client->fetchAccessTokenWithAuthCode($request->code);

        if (isset($token['error'])) {
            return redirect()->route('dashboard')->withErrors(['google' => 'Error de autorización con Google.']);
        }

        $connection = CalendarConnection::firstOrNew([
            'user_id' => $request->user()->id,
            'calendar_id' => $calendarId,
            'provider' => 'google',
        ]);

        $connection->external_calendar_id = 'primary';
        $connection->access_token = $token['access_token'];

        if (! empty($token['refresh_token'])) {
            $connection->refresh_token = $token['refresh_token'];
        }

        $connection->expires_at = now()->addSeconds($token['expires_in'] ?? 3500);
        $connection->save();

        // Importar eventos iniciales desde Google al conectar
        if ($calendar = Calendar::find($calendarId)) {
            $googleService->pullFromConnectedMembers($calendar);
        }

        return redirect()
            ->route('dashboard', ['calendar_id' => $calendarId])
            ->with('status', 'Calendario de Google conectado correctamente.');
    }

    public function pullGoogle(Request $request, Calendar $calendar, GoogleCalendarService $googleService): JsonResponse
    {
        abort_unless($calendar->members()->where('user_id', $request->user()->id)->exists(), 403);

        $changes = $googleService->pullFromConnectedMembers($calendar);

        $events = $changes > 0
            ? $calendar->entries()
                ->with(['items', 'author', 'media', 'comments.author'])
                ->where('type', 'event')
                ->orderBy('starts_at')
                ->get()
            : null;

        return response()->json([
            'synced' => true,
            'changes' => $changes,
            'events' => $events,
        ]);
    }

    public function disconnectGoogle(Request $request, Calendar $calendar): RedirectResponse
    {
        abort_unless($calendar->members()->where('user_id', $request->user()->id)->exists(), 403);

        CalendarConnection::where('user_id', $request->user()->id)
            ->where('calendar_id', $calendar->id)
            ->where('provider', 'google')
            ->delete();

        return back()->with('status', 'Calendario de Google desconectado correctamente.');
    }
}