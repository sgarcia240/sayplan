<?php

namespace App\Services;

use App\Models\CalendarConnection;
use App\Models\Entry;
use Google\Client as GoogleClient;
use Google\Service\Calendar as GoogleCalendar;
use Google\Service\Calendar\Event as GoogleEvent;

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
        $client->setPrompt('select_account consent'); // Fuerza a elegir qué cuenta de Google conectar

        // Evita error de certificado SSL en local con WAMP
        if (app()->environment('local')) {
            $client->setHttpClient(new \GuzzleHttp\Client(['verify' => false]));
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
                $client = $this->getClient();
                $client->setAccessToken([
                    'access_token' => $connection->access_token,
                    'refresh_token' => $connection->refresh_token,
                    'expires_in' => $connection->expires_at ? now()->diffInSeconds($connection->expires_at, false) : 0,
                ]);

                if ($client->isAccessTokenExpired() && $connection->refresh_token) {
                    $newToken = $client->fetchAccessTokenWithRefreshToken($connection->refresh_token);
                    if (isset($newToken['access_token'])) {
                        $connection->update([
                            'access_token' => $newToken['access_token'],
                            'expires_at' => now()->addSeconds($newToken['expires_in'] ?? 3500),
                        ]);
                    }
                }

                $service = new GoogleCalendar($client);

                // Sustituye la creación de $googleEvent dentro de pushEntryToConnectedMembers():
                if ($entry->is_all_day) {
                    $startPayload = ['date' => $entry->starts_at->format('Y-m-d')];
                    $endPayload = ['date' => ($entry->ends_at ?? $entry->starts_at->copy()->addDay())->format('Y-m-d')];
                } else {
                    $startPayload = [
                        'dateTime' => $entry->starts_at->toRfc3339String(),
                        'timeZone' => 'Europe/Madrid',
                    ];
                    $endPayload = [
                        'dateTime' => ($entry->ends_at ?? $entry->starts_at->copy()->addHour())->toRfc3339String(),
                        'timeZone' => 'Europe/Madrid',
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

                if ($connection->user_id === $entry->user_id) {
                    $entry->update([
                        'external_event_id' => $created->getId(),
                        'external_provider' => 'google',
                    ]);
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }
    public function deleteEntryFromConnectedMembers(Entry $entry): void
{
    if (! $entry->external_event_id || $entry->external_provider !== 'google') {
        return;
    }

    $connection = CalendarConnection::where('calendar_id', $entry->calendar_id)
        ->where('user_id', $entry->user_id)
        ->where('provider', 'google')
        ->first();

    if (! $connection) {
        return;
    }

    try {
        $client = $this->getClient();
        $client->setAccessToken([
            'access_token' => $connection->access_token,
            'refresh_token' => $connection->refresh_token,
            'expires_in' => $connection->expires_at ? now()->diffInSeconds($connection->expires_at, false) : 0,
        ]);

        if ($client->isAccessTokenExpired() && $connection->refresh_token) {
            $newToken = $client->fetchAccessTokenWithRefreshToken($connection->refresh_token);
            if (isset($newToken['access_token'])) {
                $connection->update([
                    'access_token' => $newToken['access_token'],
                    'expires_at' => now()->addSeconds($newToken['expires_in'] ?? 3500),
                ]);
            }
        }

        $service = new GoogleCalendar($client);
        $service->events->delete($connection->external_calendar_id ?: 'primary', $entry->external_event_id);
    } catch (\Throwable $e) {
        report($e);
    }
}
}