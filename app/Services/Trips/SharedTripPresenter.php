<?php

namespace App\Services\Trips;

use App\Models\Trip;
use App\Models\User;

/**
 * Builds the read-only data shape shown to anyone holding a trip's share
 * link. This is a strict whitelist: it must never fall back to
 * Trip::toFrontend() or otherwise pass through budget, notes, expenses,
 * chat, collaborators, or the owner's contact details.
 */
class SharedTripPresenter
{
    /**
     * @return array<string, mixed>
     */
    public function overview(Trip $trip): array
    {
        $destination = Trip::normalizeLocation($trip->getAttribute('destination'));

        return [
            'title' => $trip->title,
            'type_label' => $trip->type->label(),
            'travel_style_label' => $trip->travel_style?->label(),
            'destination' => $destination !== null ? ['label' => $destination['label']] : null,
            'start_date' => $trip->start_date?->toDateString(),
            'end_date' => $trip->end_date?->toDateString(),
            'cover_image_url' => $trip->coverImageUrl(),
            'cover_image_thumb_url' => $trip->coverImageThumbUrl(),
            'shared_by' => User::query()->find((int) $trip->user_id)?->first_name,
            'route' => $trip->publicRouteOverview(),
            'drive' => $this->drive($trip),
            'stops' => $this->stops($trip),
            'itinerary' => $this->itinerary($trip),
            'open_trip_id' => $trip->isPublic() && ! $trip->isClosed() ? (string) $trip->id : null,
        ];
    }

    /**
     * @return array{distance_km: float, duration_seconds: int}|null
     */
    private function drive(Trip $trip): ?array
    {
        $route = $trip->isRoadTrip() ? $trip->routeData() : null;

        if (empty($route['distance_km'])) {
            return null;
        }

        return [
            'distance_km' => (float) $route['distance_km'],
            'duration_seconds' => (int) ($route['duration_seconds'] ?? 0),
        ];
    }

    /**
     * @return list<array{label: string, kind: string|null}>
     */
    private function stops(Trip $trip): array
    {
        if (! $trip->isRoadTrip()) {
            return [];
        }

        $stops = [];

        foreach (Trip::coerceStructuredArray($trip->getAttribute('stops')) ?? [] as $stop) {
            if (is_array($stop) && filled($stop['label'] ?? null)) {
                $stops[] = [
                    'label' => (string) $stop['label'],
                    'kind' => isset($stop['kind']) ? (string) $stop['kind'] : null,
                ];
            }
        }

        return $stops;
    }

    /**
     * @return array{days: list<array<string, mixed>>, summary: string, packing_list: list<string>}|null
     */
    private function itinerary(Trip $trip): ?array
    {
        $itinerary = $trip->itineraryOverview();

        if ($itinerary === null) {
            return null;
        }

        return [
            'days' => array_map($this->day(...), $itinerary['days']),
            'summary' => $itinerary['summary'],
            'packing_list' => $itinerary['packing_list'],
        ];
    }

    /**
     * @param  array<string, mixed>  $day
     * @return array<string, mixed>
     */
    private function day(array $day): array
    {
        $activities = [];

        foreach (is_array($day['activities'] ?? null) ? $day['activities'] : [] as $activity) {
            if (is_array($activity)) {
                $activities[] = [
                    'time' => $activity['time'] ?? null,
                    'title' => $activity['title'] ?? '',
                    'notes' => $activity['notes'] ?? null,
                ];
            }
        }

        return [
            'day' => $day['day'] ?? null,
            'date' => $day['date'] ?? null,
            'title' => $day['title'] ?? null,
            'activities' => $activities,
        ];
    }
}
