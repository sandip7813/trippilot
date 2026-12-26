<?php

namespace App\Actions\Trips;

use App\Enums\TripReviewRole;
use App\Models\Trip;
use App\Models\TripReview;
use App\Models\User;
use App\Notifications\TripReviewReceivedNotification;
use RuntimeException;

/**
 * Writes a traveler's review of someone they travelled with, or changes the
 * one they already wrote: there is one review per person per trip.
 */
class SaveTripReview
{
    public function __invoke(Trip $trip, User $reviewer, User $reviewee, int $rating, ?string $comment): TripReview
    {
        $review = TripReview::query()
            ->where('trip_id', (string) $trip->id)
            ->where('reviewer_id', $reviewer->id)
            ->where('reviewee_id', $reviewee->id)
            ->first();

        if ($review === null) {
            $review = TripReview::query()->create([
                'trip_id' => (string) $trip->id,
                'reviewer_id' => $reviewer->id,
                'reviewee_id' => $reviewee->id,
                'reviewee_role' => $trip->isOwnedBy($reviewee) ? TripReviewRole::Organizer : TripReviewRole::Member,
                'rating' => $rating,
                'comment' => $comment,
            ]);

            $reviewee->notify(TripReviewReceivedNotification::forReview($trip, $reviewer, $reviewee, $rating));

            return $review;
        }

        if ($review->isHidden()) {
            throw new RuntimeException('Our team hid this review, so it can no longer be changed.');
        }

        $review->fill(['rating' => $rating, 'comment' => $comment]);

        // A decision on the old text doesn't cover the new one.
        if ($review->isDirty() && $review->report_resolved_at !== null) {
            $review->fill([
                'reported_at' => null,
                'report_reason' => null,
                'report_message' => null,
                'report_resolved_at' => null,
            ]);
        }

        $review->save();

        return $review;
    }
}
