<?php

namespace App\Services\Trips;

use App\Enums\TripCollaboratorRole;
use App\Enums\TripReviewRole;
use App\Models\Trip;
use App\Models\User;

/**
 * Builds the profile page data. Organizers' profiles are open to guests, so
 * this is a strict whitelist: never the email, mobile number or home city.
 */
class TravelerProfilePresenter
{
    private const int UPCOMING_TRIP_LIMIT = 6;

    public function __construct(
        private readonly OpenTripPresenter $openTripPresenter,
        private readonly TripReviewPresenter $reviewPresenter,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function profile(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'avatar' => $user->avatar,
            'bio' => $user->bio,
            'member_since' => $user->created_at?->toDateString(),
            'trips_organized' => Trip::query()->forUser($user->id)->published()->pastTrips()->count(),
            'trips_joined' => Trip::query()
                ->where('collaborators', 'elemMatch', [
                    'user_id' => $user->id,
                    'role' => TripCollaboratorRole::Member->value,
                ])
                ->pastTrips()
                ->count(),
            'organizer_rating' => $this->reviewPresenter->rating($user, TripReviewRole::Organizer),
            'member_rating' => $this->reviewPresenter->rating($user, TripReviewRole::Member),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function upcomingTrips(User $user): array
    {
        return Trip::query()
            ->forUser($user->id)
            ->published()
            ->active()
            ->upcomingOrOngoing()
            ->orderBy('start_date')
            ->limit(self::UPCOMING_TRIP_LIMIT)
            ->get()
            ->map(fn (Trip $trip): array => $this->openTripPresenter->card($trip))
            ->values()
            ->all();
    }
}
