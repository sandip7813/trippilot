<?php

namespace App\Services\Trips;

use App\Models\Trip;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;

/**
 * The printable version of a trip. People pass it around, so budget, notes
 * and other private details stay out of it.
 */
class TripItineraryDocument
{
    public function __construct(private readonly TripPackingList $packingList) {}

    public function pdf(Trip $trip, User $user): string
    {
        return Pdf::loadView('pdf.trip-itinerary', ['document' => $this->build($trip, $user)])
            ->setPaper('a4')
            ->setOption('isFontSubsettingEnabled', true)
            ->output();
    }

    /**
     * @return array<string, mixed>
     */
    public function build(Trip $trip, User $user): array
    {
        $itinerary = $trip->showsItineraryTo($user) ? $trip->itineraryOverview() : null;
        $route = $trip->isRoadTrip() ? $trip->routeData() : null;

        return [
            'title' => $trip->title,
            'dates' => $this->dates($trip),
            'type' => $trip->type->label(),
            'travelers' => $trip->travelers,
            'route' => $trip->publicRouteOverview()['timeline'],
            'distance_km' => $route['distance_km'] ?? null,
            'stops' => $this->stops($trip),
            'summary' => $itinerary['summary'] ?? '',
            'days' => $this->days($trip, $itinerary['days'] ?? []),
            'packing_list' => $this->packingList->items($trip, $user),
            'generated_at' => now()->format('d M Y'),
        ];
    }

    public function filename(Trip $trip, string $extension): string
    {
        return (Str::slug($trip->title) ?: 'trip').'-itinerary.'.$extension;
    }

    private function dates(Trip $trip): string
    {
        return collect([$trip->start_date, $trip->end_date])
            ->filter()
            ->map(fn (CarbonInterface $date): string => $date->format('D, d M Y'))
            ->unique()
            ->implode(' - ');
    }

    /**
     * @return list<string>
     */
    private function stops(Trip $trip): array
    {
        if (! $trip->isRoadTrip()) {
            return [];
        }

        $labels = [];

        foreach (Trip::coerceStructuredArray($trip->getAttribute('stops')) ?? [] as $stop) {
            if (is_array($stop) && filled($stop['label'] ?? null)) {
                $labels[] = (string) $stop['label'];
            }
        }

        return $labels;
    }

    /**
     * @param  array<int, mixed>  $days
     * @return list<array{number: int, date: string|null, title: string, city: string, activities: list<array{time: string, title: string, notes: string}>}>
     */
    private function days(Trip $trip, array $days): array
    {
        $rows = [];

        foreach (array_values(array_filter($days, is_array(...))) as $index => $day) {
            $activities = is_array($day['activities'] ?? null) ? $day['activities'] : [];

            $rows[] = [
                'number' => (int) ($day['day'] ?? $index + 1),
                'date' => $trip->itineraryDayDate($day, $index)?->format('D, d M Y'),
                'title' => (string) ($day['title'] ?? ''),
                'city' => (string) ($day['city'] ?? ''),
                'activities' => array_values(array_map(fn (array $activity): array => [
                    'time' => (string) ($activity['time'] ?? ''),
                    'title' => (string) ($activity['title'] ?? ''),
                    'notes' => (string) ($activity['notes'] ?? ''),
                ], array_filter($activities, is_array(...)))),
            ];
        }

        return $rows;
    }
}
