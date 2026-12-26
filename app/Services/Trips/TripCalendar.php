<?php

namespace App\Services\Trips;

use App\Models\Trip;
use App\Models\User;
use Carbon\CarbonInterface;

/**
 * A trip as an iCalendar (.ics) file: one all-day entry per planned day, or
 * one entry for the whole trip when it has no day-by-day plan.
 */
class TripCalendar
{
    public function build(Trip $trip, User $user): string
    {
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//TripPilot//Trip itinerary//EN',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:'.$this->escape($trip->title),
        ];

        foreach ($this->events($trip, $user) as $event) {
            array_push($lines, ...$this->eventLines($trip, $event));
        }

        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", array_map($this->fold(...), $lines))."\r\n";
    }

    /**
     * @return list<array{key: string, summary: string, location: string, description: string, starts_on: CarbonInterface, ends_on: CarbonInterface}>
     */
    private function events(Trip $trip, User $user): array
    {
        $destination = (string) (Trip::normalizeLocation($trip->getAttribute('destination'))['label'] ?? '');
        $itinerary = $trip->showsItineraryTo($user) ? $trip->itineraryOverview() : null;
        $events = [];

        foreach (array_values(array_filter($itinerary['days'] ?? [], is_array(...))) as $index => $day) {
            $date = $trip->itineraryDayDate($day, $index);

            if ($date !== null) {
                $number = (int) ($day['day'] ?? $index + 1);
                $events[] = [
                    'key' => 'day-'.($index + 1),
                    'summary' => $trip->title.": Day {$number}".(filled($day['title'] ?? null) ? " - {$day['title']}" : ''),
                    'location' => (string) ($day['city'] ?? '') ?: $destination,
                    'description' => $this->dayDescription($day),
                    'starts_on' => $date,
                    'ends_on' => $date,
                ];
            }
        }

        if ($events === [] && $trip->start_date !== null) {
            $events[] = [
                'key' => 'trip',
                'summary' => $trip->title,
                'location' => $destination,
                'description' => $itinerary['summary'] ?? '',
                'starts_on' => $trip->start_date,
                'ends_on' => $trip->end_date ?? $trip->start_date,
            ];
        }

        return $events;
    }

    /**
     * @param  array<string, mixed>  $day
     */
    private function dayDescription(array $day): string
    {
        $lines = [];

        foreach (is_array($day['activities'] ?? null) ? $day['activities'] : [] as $activity) {
            if (is_array($activity)) {
                $lines[] = trim(($activity['time'] ?? '').' '.($activity['title'] ?? ''));

                if (filled($activity['notes'] ?? null)) {
                    $lines[] = '  '.$activity['notes'];
                }
            }
        }

        return implode("\n", $lines);
    }

    /**
     * The UID never changes and SEQUENCE grows with each trip edit, so
     * importing the file again updates the entries instead of doubling them.
     *
     * @param  array{key: string, summary: string, location: string, description: string, starts_on: CarbonInterface, ends_on: CarbonInterface}  $event
     * @return list<string>
     */
    private function eventLines(Trip $trip, array $event): array
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'trippilot';
        $url = route($trip->isRoadTrip() ? 'road-trips.show' : 'trips.show', $trip);
        $description = trim($event['description']."\n\n".$url);

        return [
            'BEGIN:VEVENT',
            "UID:trip-{$trip->id}-{$event['key']}@{$host}",
            'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z'),
            'SEQUENCE:'.($trip->updated_at?->getTimestamp() ?? 0),
            'DTSTART;VALUE=DATE:'.$event['starts_on']->format('Ymd'),
            // The end date of an all-day entry is the day after its last day.
            'DTEND;VALUE=DATE:'.$event['ends_on']->copy()->addDay()->format('Ymd'),
            'SUMMARY:'.$this->escape($event['summary']),
            ...($event['location'] !== '' ? ['LOCATION:'.$this->escape($event['location'])] : []),
            'DESCRIPTION:'.$this->escape($description),
            'TRANSP:TRANSPARENT',
            'END:VEVENT',
        ];
    }

    private function escape(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = (string) preg_replace('/[\x00-\x09\x0B-\x1F\x7F]/', ' ', $text);

        return str_replace(['\\', ';', ',', "\n"], ['\\\\', '\\;', '\\,', '\\n'], $text);
    }

    /**
     * Lines may be 75 bytes at most; longer ones continue on the next line
     * after a space, without splitting a character.
     */
    private function fold(string $line): string
    {
        $folded = [];

        while (strlen($line) > 74) {
            $part = mb_strcut($line, 0, 74, 'UTF-8');
            $folded[] = $part;
            $line = substr($line, strlen($part));
        }

        $folded[] = $line;

        return implode("\r\n ", $folded);
    }
}
