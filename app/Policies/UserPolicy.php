<?php

namespace App\Policies;

use App\Enums\TripCollaboratorRole;
use App\Enums\TripJoinRequestStatus;
use App\Models\Trip;
use App\Models\TripJoinRequest;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Organizers' profiles are open to everyone, guests included. Any other
     * profile is only for its owner, admins, and the organizer of a trip the
     * person joined or is asking to join.
     */
    public function viewProfile(?User $user, User $profile): bool
    {
        if ($user !== null && ($user->id === $profile->id || $user->isAdmin())) {
            return true;
        }

        return $profile->hasPublicProfile() || ($user !== null && $this->organizesTripFor($user, $profile));
    }

    private function organizesTripFor(User $organizer, User $traveler): bool
    {
        $hasTraveledTogether = Trip::query()
            ->forUser($organizer->id)
            ->where(fn ($query) => $query
                ->where('collaborators', 'elemMatch', [
                    'user_id' => $traveler->id,
                    'role' => TripCollaboratorRole::Member->value,
                ])
                ->orWhere('past_member_ids', $traveler->id))
            ->exists();

        if ($hasTraveledTogether) {
            return true;
        }

        $requestedTripIds = TripJoinRequest::query()
            ->where('user_id', $traveler->id)
            ->where('status', TripJoinRequestStatus::Pending->value)
            ->pluck('trip_id')
            ->all();

        return $requestedTripIds !== []
            && Trip::query()->forUser($organizer->id)->whereIn('id', $requestedTripIds)->exists();
    }

    public function updateRole(User $user, User $target): bool
    {
        if ($user->id === $target->id) {
            return false;
        }

        if ($target->isSuperAdmin() && ! $user->isSuperAdmin()) {
            return false;
        }

        return $user->isAdmin();
    }

    /**
     * Only super admins can add credits, and only to users who spend them.
     */
    public function grantCredits(User $user, User $target): bool
    {
        return $user->isSuperAdmin() && ! $target->isExemptFromCredits();
    }
}
