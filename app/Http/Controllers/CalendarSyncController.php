<?php

namespace App\Http\Controllers;

use App\Models\Calendar;
use App\Models\Entry;
use Illuminate\Http\Response;
use App\Models\CalendarConnection;
use App\Services\GoogleCalendarService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CalendarSyncController extends Controller
{
    /**
     * Feed público privado por token (.ics) para Apple Calendar, Google Calendar y Outlook.
     */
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

    CalendarConnection::updateOrCreate(
        [
            'user_id' => $request->user()->id,
            'calendar_id' => $calendarId,
            'provider' => 'google',
        ],
        [
            'external_calendar_id' => 'primary',
            'access_token' => $token['access_token'],
            'refresh_token' => $token['refresh_token'] ?? null,
            'expires_at' => now()->addSeconds($token['expires_in'] ?? 3500),
        ]
    );

    return redirect()->route('dashboard', ['calendar_id' => $calendarId]);
}
public function disconnectGoogle(Calendar $calendar)
{
    // Verifica que el usuario tiene permiso sobre el calendario (ajusta según tu lógica de roles/owner)
    abort_unless($calendar->users()->where('user_id', auth()->id())->exists(), 403);

    $calendar->update([
        'google_access_token' => null,
        'google_refresh_token' => null,
        'google_token_expires_at' => null,
        'google_calendar_id' => null,
    ]);

    return back()->with('status', 'Calendario de Google desconectado correctamente.');
}
}