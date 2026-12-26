<?php

namespace App\Actions\Trips;

use App\Enums\TripCopyAccess;
use App\Enums\TripStatus;
use App\Exceptions\RoadTripException;
use App\Models\Trip;
use App\Models\User;
use App\Services\RoadTrips\RoadTripRouteService;
use App\Services\Trips\TripPackingList;
use Carbon\CarbonInterface;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;

/**
 * Creates a new private trip from an existing one, moved to a new start date.
 *
 * The new trip is built from a whitelist: people, expenses, chat, group
 * details and links stay behind, and what else is taken depends on the
 * TripCopyAccess of the person copying.
 */
class CopyTrip
{
    public function __construct(
        private readonly SyncTripCoverImage $syncTripCoverImage,
        private readonly RoadTripRouteService $routeService,
        private readonly TripPackingList $packingList,
    ) {}

    /**
     * @param  array{title: string, start_date: string, travelers: int}  $details
     */
    public function __invoke(Trip $source, User $user, TripCopyAccess $access, array $details): Trip
    {
        $startDate = Carbon::parse($details['start_date'])->startOfDay();
        $itinerary = $this->itinerary($source, $access, $startDate);

        $copy = Trip::query()->create([
            'user_id' => $user->id,
            'type' => $source->type,
            'travel_style' => $source->travel_style,
            'title' => $details['title'],
            'origin' => Trip::normalizeLocation($source->getAttribute('origin')),
            'destination' => Trip::normalizeLocation($source->getAttribute('destination')),
            'route_mode' => $source->route_mode,
            'waypoints' => $this->waypoints($source, $access),
            'returns_to_origin' => $source->returns_to_origin,
            'trip_scope' => $source->trip_scope,
            'start_date' => $startDate->toDateString(),
            'end_date' => $startDate->copy()->addDays($this->nights($source))->toDateString(),
            'budget' => $access === TripCopyAccess::Full ? $source->budget : null,
            'travelers' => $details['travelers'],
            'status' => $itinerary['days'] === [] ? TripStatus::Draft : TripStatus::Planned,
            'is_favorite' => false,
            'notes' => $access === TripCopyAccess::Full ? $source->notes : null,
            'itinerary' => $itinerary,
            ...($source->isRoadTrip() ? $this->roadTripAttributes($source, $access) : []),
        ]);

        $this->packingList->copy($source, $copy, $user);

        ($this->syncTripCoverImage)($copy, onlyIfMissing: true);

        if ($copy->isRoadTrip() && $copy->routeData() === null) {
            try {
                $this->routeService->computeAndStore($copy);
            } catch (RoadTripException) {
                // The trip page offers to calculate the route again.
            }
        }

        return $copy;
    }

    private function nights(Trip $source): int
    {
        if ($source->start_date === null || $source->end_date === null) {
            return 0;
        }

        return max(0, (int) $source->start_date->diffInDays($source->end_date));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function waypoints(Trip $source, TripCopyAccess $access): array
    {
        $waypoints = Trip::normalizeWaypoints(array_values(Trip::coerceStructuredArray($source->getAttribute('waypoints')) ?? []));

        if ($access === TripCopyAccess::Full) {
            return $waypoints;
        }

        return array_map(fn (array $waypoint): array => [...$waypoint, 'notes' => null], $waypoints);
    }

    /**
     * @return array{days: array<int, array<string, mixed>>, summary: string, packing_list: array<int, string>, budget_breakdown: array<string, mixed>}
     */
    private function itinerary(Trip $source, TripCopyAccess $access, CarbonInterface $startDate): array
    {
        $overview = $access->includesItinerary($source) ? $source->itineraryOverview() : null;

        if ($overview === null) {
            return Trip::emptyItinerary();
        }

        $original = Trip::coerceStructuredArray($source->getAttribute('itinerary')) ?? [];
        $budgetBreakdown = $original['budget_breakdown'] ?? null;
        $days = array_values(array_filter($overview['days'], is_array(...)));

        return [
            'days' => array_map(
                fn (array $day, int $index): array => $this->day($day, $index, $source->start_date, $startDate),
                $days,
                array_keys($days),
            ),
            'summary' => $overview['summary'],
            'packing_list' => $overview['packing_list'],
            'budget_breakdown' => $access === TripCopyAccess::Full && is_array($budgetBreakdown) ? $budgetBreakdown : [],
        ];
    }

    /**
     * @param  array<string, mixed>  $day
     * @return array<string, mixed>
     */
    private function day(array $day, int $index, ?CarbonInterface $oldStart, CarbonInterface $newStart): array
    {
        $activities = is_array($day['activities'] ?? null) ? $day['activities'] : [];
        $date = (string) ($day['date'] ?? '');

        $daysAfterStart = $oldStart !== null && Carbon::hasFormat($date, 'Y-m-d')
            ? (int) $oldStart->copy()->startOfDay()->diffInDays(Carbon::parse($date))
            : max(0, (int) ($day['day'] ?? $index + 1) - 1);

        return [
            ...Arr::only($day, ['day', 'title', 'city', 'waypoint_sequence']),
            'date' => $newStart->copy()->addDays($daysAfterStart)->toDateString(),
            'activities' => array_values(array_map(
                fn (array $activity): array => Arr::only($activity, ['time', 'title', 'notes', 'city', 'kind']),
                array_filter($activities, is_array(...)),
            )),
        ];
    }

    /**
     * The driving route runs through the stops, so it is only reused when the
     * copy has the same stops; otherwise it is calculated again.
     *
     * @return array<string, mixed>
     */
    private function roadTripAttributes(Trip $source, TripCopyAccess $access): array
    {
        $profile = Trip::coerceStructuredArray($source->getAttribute('road_profile')) ?? [];
        $sourceStops = array_values(array_filter(
            Trip::coerceStructuredArray($source->getAttribute('stops')) ?? [],
            is_array(...),
        ));
        $stops = $access->includesStops() ? $sourceStops : [];

        if ($access !== TripCopyAccess::Full) {
            $profile = Arr::only($profile, ['vehicle_class', 'fuel_type', 'driving_pace', 'avoid_tolls', 'avoid_highways']);
            $stops = array_map(fn (array $stop): array => [...$stop, 'notes' => ''], $stops);
        }

        return [
            'road_profile' => $profile,
            'stops' => $stops,
            'suggested_breaks' => [],
            'route' => count($stops) === count($sourceStops) ? $source->routeData() : null,
        ];
    }
}
