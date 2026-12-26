<?php

namespace App\Policies;

use App\Models\TripReview;
use App\Models\User;

class TripReviewPolicy
{
    /**
     * A review an admin hid can't be removed by its author, who could
     * otherwise post it again.
     */
    public function delete(User $user, TripReview $review): bool
    {
        return $review->reviewer_id === $user->id && ! $review->isHidden();
    }

    public function reply(User $user, TripReview $review): bool
    {
        return $review->reviewee_id === $user->id && ! $review->isHidden();
    }

    public function report(User $user, TripReview $review): bool
    {
        return $this->reply($user, $review) && ! $review->isReported();
    }

    public function moderate(User $user): bool
    {
        return $user->isAdmin();
    }
}
