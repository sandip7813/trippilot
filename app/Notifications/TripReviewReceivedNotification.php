<?php

namespace App\Notifications;

use App\Models\Trip;
use App\Models\User;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class TripReviewReceivedNotification extends Notification
{
    public function __construct(
        public string $tripId,
        public string $tripTitle,
        public string $reviewerName,
        public int $revieweeId,
        public int $rating,
    ) {}

    public static function forReview(Trip $trip, User $reviewer, User $reviewee, int $rating): self
    {
        return new self((string) $trip->id, $trip->title, $reviewer->name, $reviewee->id, $rating);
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
        $stars = $this->rating.' '.Str::plural('star', $this->rating);

        return [
            'trip_id' => $this->tripId,
            'is_review' => true,
            'title' => 'You got a new review',
            'message' => "{$this->reviewerName} gave you {$stars} for \"{$this->tripTitle}\".",
            'url' => route('travelers.show', $this->revieweeId, absolute: false),
        ];
    }
}
