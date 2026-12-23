<?php

namespace App\Http\Controllers;

use App\Models\Calendar;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

class CalendarIcsFeedController extends Controller
{
    public function show(string $token): Response
    {
        $calendar = Calendar::where('ics_token', $token)->firstOrFail();

        $events = $calendar->entries()
            ->where('type', 'event')
            ->whereNotNull('starts_at')
            ->orderBy('starts_at')
            ->get();

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//SayPlan//ES',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:' . $this->escapeIcs($calendar->name . ' (SayPlan)'),
            'X-WR-TIMEZONE:Europe/Madrid',
            'REFRESH-INTERVAL;VALUE=DURATION:PT1H',
            'X-PUBLISHED-TTL:PT1H',
        ];

        foreach ($events as $event) {
            $start = Carbon::parse($event->starts_at);
            $lines[] = 'BEGIN:VEVENT';
            $lines[] = "UID:sayplan-event-{$event->id}@sayplan.app";
            $lines[] = 'DTSTAMP:' . now()->utc()->format('Ymd\THis\Z');

            if ($event->is_all_day) {
                $end = $event->ends_at
                    ? Carbon::parse($event->ends_at)
                    : $start->copy()->addDay();
                $lines[] = 'DTSTART;VALUE=DATE:' . $start->format('Ymd');
                $lines[] = 'DTEND;VALUE=DATE:' . $end->format('Ymd');
            } else {
                $end = $event->ends_at
                    ? Carbon::parse($event->ends_at)
                    : $start->copy()->addHour();
                $lines[] = 'DTSTART:' . $start->copy()->utc()->format('Ymd\THis\Z');
                $lines[] = 'DTEND:' . $end->copy()->utc()->format('Ymd\THis\Z');
            }

            $lines[] = 'SUMMARY:' . $this->escapeIcs($event->title);

            if (!empty($event->location)) {
                $lines[] = 'LOCATION:' . $this->escapeIcs($event->location);
            }

            if (!empty($event->content)) {
                $lines[] = 'DESCRIPTION:' . $this->escapeIcs($event->content);
            }

            $lines[] = 'END:VEVENT';
        }

        $lines[] = 'END:VCALENDAR';

        return response(implode("\r\n", $lines) . "\r\n", 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'inline; filename="sayplan.ics"',
            'Cache-Control' => 'no-cache, must-revalidate',
        ]);
    }

    private function escapeIcs(string $text): string
    {
        return str_replace(
            ['\\', "\r\n", "\n", "\r", ',', ';'],
            ['\\\\', '\\n', '\\n', '\\n', '\\,', '\\;'],
            $text
        );
    }
}
