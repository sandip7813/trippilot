<?php

namespace App\Services\Trips;

use App\Enums\TripJoinRequestStatus;
use App\Models\Trip;
use App\Models\TripJoinRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Join requests waiting for an organizer's answer, across all their trips.
 * Closed, archived and past trips are left out: nobody can join those.
 */
class PendingJoinRequests
{
    private const int NAMES_PER_TRIP = 2;

    public function countFor(User $organizer): int
    {
        $tripIds = $this->openTripsOf($organizer)->pluck('id')->map(fn (mixed $id): string => (string) $id)->all();

        return $tripIds === [] ? 0 : $this->pending($tripIds)->count();
    }

    /**
     * The trips with someone waiting, soonest departure first, each with its
     * requests, longest wait first.
     *
     * @return Collection<int, array{trip: Trip, requests: Collection<int, TripJoinRequest>}>
     */
    public function byTrip(User $organizer): Collection
    {
        $trips = $this->openTripsOf($organizer)->orderBy('start_date')->get();

        $requests = $this->pending($trips->map(fn (Trip $trip): string => (string) $trip->id)->all())
            ->orderBy('created_at')
            ->get()
            ->groupBy('trip_id');

        return $trips
            ->filter(fn (Trip $trip): bool => $requests->has((string) $trip->id))
            ->map(fn (Trip $trip): array => ['trip' => $trip, 'requests' => $requests->get((string) $trip->id)])
            ->values()
            ->toBase();
    }

    /**
     * What the dashboard shows: who is waiting on which trip.
     *
     * @return list<array{id: string, title: string, start_date: string|null, count: int, names: list<string>}>
     */
    public function summary(User $organizer): array
    {
        $groups = $this->byTrip($organizer);
        $names = User::query()
            ->whereIn('id', $groups->flatMap(fn (array $group): Collection => $group['requests']->pluck('user_id'))->unique()->all())
            ->pluck('first_name', 'id');

        return $groups->map(fn (array $group): array => [
            'id' => (string) $group['trip']->id,
            'title' => $group['trip']->title,
            'start_date' => $group['trip']->start_date?->toDateString(),
            'count' => $group['requests']->count(),
            'names' => $group['requests']
                ->take(self::NAMES_PER_TRIP)
                ->map(fn (TripJoinRequest $request): string => $names->get($request->user_id) ?? 'Deleted user')
                ->values()
                ->all(),
        ])->all();
    }

    /**
     * @return Builder<Trip>
     */
    private function openTripsOf(User $organizer): Builder
    {
        return Trip::query()->forUser($organizer->id)->active()->upcomingOrOngoing();
    }

    /**
     * @param  list<string>  $tripIds
     * @return Builder<TripJoinRequest>
     */
    private function pending(array $tripIds): Builder
    {
        return TripJoinRequest::query()
            ->whereIn('trip_id', $tripIds)
            ->where('status', TripJoinRequestStatus::Pending->value);
    }
}
