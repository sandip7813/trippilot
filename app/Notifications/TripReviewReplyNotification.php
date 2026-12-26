<?php

namespace App\Notifications;

use App\Models\TripReview;
use App\Models\User;
use Illuminate\Notifications\Notification;

class TripReviewReplyNotification extends Notification
{
    public function __construct(
        public string $tripId,
        public string $replierName,
    ) {}

    public static function forReview(TripReview $review, User $replier): self
    {
        return new self($review->trip_id, $replier->name);
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{trip_id: string, is_review: bool, title: string, message: string, url: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'trip_id' => $this->tripId,
            'is_review' => true,
            'title' => 'Reply to your review',
            'message' => "{$this->replierName} replied to your review.",
            'url' => route('trips.reviews.index', $this->tripId, absolute: false),
        ];
    }
}
