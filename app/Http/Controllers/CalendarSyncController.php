<?php

namespace App\Http\Controllers;

use App\Models\Calendar;
use App\Models\CalendarConnection;
use App\Services\GoogleCalendarService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Throwable;

class CalendarSyncController extends Controller
{
    private function authorizeCalendarAccess(Request $request, Calendar $calendar): void
    {
        abort_unless(
            $calendar->members()->where('user_id', $request->user()->id)->exists()
            || (int) $calendar->owner_id === (int) $request->user()->id,
            403
        );
    }

    public function feed(string $token): Response
    {
        abort_if(strlen($token) < 16, 404);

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
        $this->authorizeCalendarAccess($request, $calendar);

        $state = Str::random(40);
        session([
            'google_sync_calendar_id' => $calendar->id,
            'google_oauth_state' => $state,
        ]);

        $client = $googleService->getClient();
        $client->setState($state);

        return redirect()->away($client->createAuthUrl());
    }

    public function handleGoogleCallback(Request $request, GoogleCalendarService $googleService): RedirectResponse
    {
        $calendarId = session()->pull('google_sync_calendar_id');
        $expectedState = session()->pull('google_oauth_state');
        $receivedState = (string) $request->query('state', '');

        if (
            ! $calendarId
            || ! $request->filled('code')
            || ! $expectedState
            || ! hash_equals($expectedState, $receivedState)
        ) {
            return redirect()->route('dashboard')->withErrors(['google' => 'No se pudo completar la conexión con Google (sesión o estado no válido).']);
        }

        $calendar = Calendar::find($calendarId);
        if (! $calendar) {
            return redirect()->route('dashboard')->withErrors(['google' => 'El calendario ya no existe.']);
        }

        $this->authorizeCalendarAccess($request, $calendar);

        try {
            $client = $googleService->getClient();
            $token = $client->fetchAccessTokenWithAuthCode((string) $request->query('code'));
        } catch (Throwable $e) {
            Log::error('Excepción obteniendo token OAuth de Google: ' . $e->getMessage());
            return redirect()->route('dashboard', ['calendar_id' => $calendarId])
                ->withErrors(['google' => 'Error de conexión al autorizar con Google.']);
        }

        if (isset($token['error']) || empty($token['access_token'])) {
            return redirect()->route('dashboard', ['calendar_id' => $calendarId])
                ->withErrors(['google' => 'Error de autorización con Google.']);
        }

        $connection = CalendarConnection::firstOrNew([
            'user_id' => $request->user()->id,
            'calendar_id' => $calendar->id,
            'provider' => 'google',
        ]);

        $connection->external_calendar_id = 'primary';
        $connection->access_token = $token['access_token'];

        if (! empty($token['refresh_token'])) {
            $connection->refresh_token = $token['refresh_token'];
        }

        $connection->expires_at = now()->addSeconds((int) ($token['expires_in'] ?? 3500));
        $connection->save();

        // Importar eventos iniciales desde Google al conectar sin romper si Google falla
        try {
            $googleService->pullFromConnectedMembers($calendar);
        } catch (Throwable $e) {
            Log::error('Error en sincronización inicial de Google Calendar: ' . $e->getMessage(), [
                'calendar_id' => $calendar->id,
            ]);
        }

        return redirect()
            ->route('dashboard', ['calendar_id' => $calendar->id])
            ->with('status', 'Calendario de Google conectado correctamente.');
    }

    public function pullGoogle(Request $request, Calendar $calendar, GoogleCalendarService $googleService): JsonResponse
    {
        $this->authorizeCalendarAccess($request, $calendar);

        $cacheKey = "google_pull_calendar_{$calendar->id}";
        $changes = 0;
        $cached = false;

        // Solo llamar a Google si han pasado más de 45 segundos desde el último pull
        if (Cache::has($cacheKey)) {
            $cached = true;
        } else {
            try {
                $changes = $googleService->pullFromConnectedMembers($calendar);
                Cache::put($cacheKey, true, now()->addSeconds(45));
            } catch (Throwable $e) {
                Log::error('Error en pull automático de Google Calendar: ' . $e->getMessage(), [
                    'calendar_id' => $calendar->id,
                ]);

                return response()->json([
                    'synced' => false,
                    'message' => 'No se pudo sincronizar con Google Calendar en este momento.',
                ], 502);
            }
        }

        $events = $calendar->entries()
            ->with(['items', 'author', 'media', 'comments.author'])
            ->where('type', 'event')
            ->where(function ($query) {
                $query->where('starts_at', '>=', now()->subMonths(3))
                    ->orWhereNull('starts_at');
            })
            ->orderBy('starts_at')
            ->get();

        return response()->json([
            'synced' => true,
            'changes' => $changes,
            'cached' => $cached,
            'events' => $events,
        ]);
    }

    public function disconnectGoogle(Request $request, Calendar $calendar): RedirectResponse
    {
        $this->authorizeCalendarAccess($request, $calendar);

        CalendarConnection::where('user_id', $request->user()->id)
            ->where('calendar_id', $calendar->id)
            ->where('provider', 'google')
            ->delete();

        return back()->with('status', 'Calendario de Google desconectado correctamente.');
    }
}