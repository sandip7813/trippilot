<?php

namespace App\Services\Trips;

use App\Enums\TripCollaboratorRole;
use App\Enums\TripPhase;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Upcoming trips behind each sidebar link. Every count uses the same rules as
 * the page it links to, so the badge matches that page's list.
 */
class UpcomingTripCounts
{
    /**
     * @return array{trips: int, road_trips: int, group_tours: int}
     */
    public function forUser(User $user): array
    {
        return [
            'trips' => $this->upcoming()->forUserOrCollaborator($user->id)->count(),
            'road_trips' => $this->upcoming()->forUser($user->id)->road()->count(),
            'group_tours' => $this->upcoming()
                ->where(fn (Builder $query) => $query
                    ->where(fn (Builder $query) => $query
                        ->where('user_id', $user->id)
                        ->published())
                    ->orWhere('collaborators', 'elemMatch', [
                        'user_id' => $user->id,
                        'role' => TripCollaboratorRole::Member->value,
                    ]))
                ->count(),
        ];
    }

    /**
     * @return Builder<Trip>
     */
    private function upcoming(): Builder
    {
        return Trip::query()->active()->inPhase(TripPhase::Upcoming);
    }
}
