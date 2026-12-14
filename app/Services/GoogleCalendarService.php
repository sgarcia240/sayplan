<?php

namespace App\Services;

use App\Models\CalendarConnection;
use App\Models\Entry;
use Google\Client as GoogleClient;
use Google\Service\Calendar as GoogleCalendar;
use Google\Service\Calendar\Event as GoogleEvent;
use Illuminate\Support\Facades\Log;

class GoogleCalendarService
{
    public function getClient(): GoogleClient
    {
        $client = new GoogleClient();
        $client->setClientId(config('services.google.client_id'));
        $client->setClientSecret(config('services.google.client_secret'));
        $client->setRedirectUri(config('services.google.redirect'));
        $client->addScope(GoogleCalendar::CALENDAR_EVENTS);
        $client->setAccessType('offline');
        $client->setPrompt('select_account consent');

        if (app()->environment('local')) {
            $client->setHttpClient(new \GuzzleHttp\Client(['verify' => false]));
        }

        return $client;
    }

    private function buildAuthorizedClient(CalendarConnection $connection): GoogleClient
    {
        $client = $this->getClient();

        $expiresAt = $connection->expires_at ? $connection->expires_at->timestamp : (time() - 60);
        $created = $expiresAt - 3600;

        $client->setAccessToken([
            'access_token' => $connection->access_token,
            'refresh_token' => $connection->refresh_token,
            'expires_in' => 3600,
            'created' => $created,
        ]);

        if ($client->isAccessTokenExpired()) {
            if (! $connection->refresh_token) {
                throw new \RuntimeException('Token caducado sin refresh_token.');
            }

            $newToken = $client->fetchAccessTokenWithRefreshToken($connection->refresh_token);

            if (isset($newToken['error'])) {
                throw new \RuntimeException('Error refrescando token: ' . ($newToken['error_description'] ?? $newToken['error']));
            }

            if (isset($newToken['access_token'])) {
                $connection->update([
                    'access_token' => $newToken['access_token'],
                    'refresh_token' => $newToken['refresh_token'] ?? $connection->refresh_token,
                    'expires_at' => now()->addSeconds($newToken['expires_in'] ?? 3500),
                ]);

                $client->setAccessToken($newToken);
            }
        }

        return $client;
    }

    public function pushEntryToConnectedMembers(Entry $entry): void
    {
        if ($entry->type !== 'event' || ! $entry->starts_at) {
            return;
        }

        $connections = CalendarConnection::where('calendar_id', $entry->calendar_id)
            ->where('provider', 'google')
            ->get();

        foreach ($connections as $connection) {
            try {
                $client = $this->buildAuthorizedClient($connection);
                $service = new GoogleCalendar($client);

                $tz = 'Europe/Madrid';
                $startsAt = $entry->starts_at->copy()->timezone($tz);
                $endsAt = $entry->ends_at ? $entry->ends_at->copy()->timezone($tz) : null;

                if ($entry->is_all_day) {
                    $startDate = $startsAt->format('Y-m-d');
                    $endDate = ($endsAt && $endsAt->format('Y-m-d') > $startDate)
                        ? $endsAt->format('Y-m-d')
                        : $startsAt->copy()->addDay()->format('Y-m-d');

                    $startPayload = ['date' => $startDate];
                    $endPayload = ['date' => $endDate];
                } else {
                    $startPayload = [
                        'dateTime' => $startsAt->toRfc3339String(),
                        'timeZone' => $tz,
                    ];
                    $endPayload = [
                        'dateTime' => ($endsAt ?? $startsAt->copy()->addHour())->toRfc3339String(),
                        'timeZone' => $tz,
                    ];
                }

                $googleEvent = new GoogleEvent([
                    'summary' => $entry->title,
                    'location' => $entry->location,
                    'description' => trim(($entry->content ?? '') . ($entry->raw_transcription ? "\nDictado en SayPlan: \"{$entry->raw_transcription}\"" : '')),
                    'start' => $startPayload,
                    'end' => $endPayload,
                ]);

                $created = $service->events->insert($connection->external_calendar_id ?: 'primary', $googleEvent);

                if ((int) $connection->user_id === (int) $entry->user_id || ! $entry->external_event_id) {
                    $entry->forceFill([
                        'external_event_id' => $created->getId(),
                        'external_provider' => 'google',
                    ])->save();
                }

                Log::info('Evento creado en Google Calendar', [
                    'entry_id' => $entry->id,
                    'google_event_id' => $created->getId(),
                    'db_external_event_id' => $entry->fresh()->external_event_id,
                ]);
            } catch (\Throwable $e) {
                Log::error('Fallo al subir evento a Google Calendar: ' . $e->getMessage(), [
                    'entry_id' => $entry->id,
                    'connection_id' => $connection->id,
                ]);
            }
        }
    }
    public function updateEntryInConnectedMembers(Entry $entry): void
    {
        if (! $entry->external_event_id || $entry->external_provider !== 'google') {
            return;
        }

        if ($entry->type !== 'event' || ! $entry->starts_at) {
            $this->deleteEntryFromConnectedMembers($entry);
            return;
        }

        $connection = CalendarConnection::where('calendar_id', $entry->calendar_id)
            ->where('user_id', $entry->user_id)
            ->where('provider', 'google')
            ->first()
            ?? CalendarConnection::where('calendar_id', $entry->calendar_id)
                ->where('user_id', auth()->id())
                ->where('provider', 'google')
                ->first()
            ?? CalendarConnection::where('calendar_id', $entry->calendar_id)
                ->where('provider', 'google')
                ->first();

        if (! $connection) {
            return;
        }

        try {
            $client = $this->buildAuthorizedClient($connection);
            $service = new GoogleCalendar($client);

            $tz = 'Europe/Madrid';
            $startsAt = $entry->starts_at->copy()->timezone($tz);
            $endsAt = $entry->ends_at ? $entry->ends_at->copy()->timezone($tz) : null;

            if ($entry->is_all_day) {
                $startDate = $startsAt->format('Y-m-d');
                $endDate = ($endsAt && $endsAt->format('Y-m-d') > $startDate)
                    ? $endsAt->format('Y-m-d')
                    : $startsAt->copy()->addDay()->format('Y-m-d');

                $startPayload = ['date' => $startDate];
                $endPayload = ['date' => $endDate];
            } else {
                $startPayload = [
                    'dateTime' => $startsAt->toRfc3339String(),
                    'timeZone' => $tz,
                ];
                $endPayload = [
                    'dateTime' => ($endsAt ?? $startsAt->copy()->addHour())->toRfc3339String(),
                    'timeZone' => $tz,
                ];
            }

            $calendarId = $connection->external_calendar_id ?: 'primary';
            $googleEvent = $service->events->get($calendarId, $entry->external_event_id);

            $googleEvent->setSummary($entry->title);
            $googleEvent->setLocation($entry->location);
            $googleEvent->setDescription(trim(($entry->content ?? '') . ($entry->raw_transcription ? "\nDictado en SayPlan: \"{$entry->raw_transcription}\"" : '')));
            $googleEvent->setStart(new \Google\Service\Calendar\EventDateTime($startPayload));
            $googleEvent->setEnd(new \Google\Service\Calendar\EventDateTime($endPayload));

            // Si el evento había sido borrado (en papelera) en Google, restaurarlo
            if ($googleEvent->getStatus() === 'cancelled') {
                $googleEvent->setStatus('confirmed');
            }

            $updated = $service->events->update($calendarId, $entry->external_event_id, $googleEvent);

            Log::info('Evento actualizado en Google Calendar', [
                'entry_id' => $entry->id,
                'calendar_id' => $calendarId,
                'external_event_id' => $entry->external_event_id,
                'status' => $updated->getStatus(),
                'google_summary' => $updated->getSummary(),
                'google_start' => $updated->getStart()?->getDateTime() ?? $updated->getStart()?->getDate(),
                'google_link' => $updated->getHtmlLink(),
            ]);
        } catch (\Throwable $e) {
            Log::error('Fallo al actualizar evento en Google Calendar: ' . $e->getMessage(), [
                'entry_id' => $entry->id,
                'external_event_id' => $entry->external_event_id,
                'google_summary' => $updated->getSummary(),
                'google_start' => $updated->getStart(),
                'google_link' => $updated->getHtmlLink(),
            ]);
        }
    }

    public function deleteEntryFromConnectedMembers(Entry $entry): void
    {
        if (! $entry->external_event_id || $entry->external_provider !== 'google') {
            Log::warning('Borrado omitido en Google: entrada sin external_event_id', [
                'entry_id' => $entry->id,
                'external_event_id' => $entry->external_event_id,
                'external_provider' => $entry->external_provider,
            ]);
            return;
        }

        $connection = CalendarConnection::where('calendar_id', $entry->calendar_id)
            ->where('user_id', $entry->user_id)
            ->where('provider', 'google')
            ->first()
            ?? CalendarConnection::where('calendar_id', $entry->calendar_id)
                ->where('user_id', auth()->id())
                ->where('provider', 'google')
                ->first()
            ?? CalendarConnection::where('calendar_id', $entry->calendar_id)
                ->where('provider', 'google')
                ->first();

        if (! $connection) {
            Log::warning('Borrado omitido en Google: sin CalendarConnection activa', [
                'entry_id' => $entry->id,
            ]);
            return;
        }

        try {
            $client = $this->buildAuthorizedClient($connection);
            $service = new GoogleCalendar($client);
            $service->events->delete($connection->external_calendar_id ?: 'primary', $entry->external_event_id);

            Log::info('Evento eliminado de Google Calendar', [
                'entry_id' => $entry->id,
                'external_event_id' => $entry->external_event_id,
            ]);
        } catch (\Throwable $e) {
            Log::error('Fallo al eliminar evento en Google Calendar: ' . $e->getMessage(), [
                'entry_id' => $entry->id,
                'external_event_id' => $entry->external_event_id,
            ]);
        }
    }
}