<?php

namespace App\Notifications;

use App\Models\Trip;
use Illuminate\Notifications\Notification;

/**
 * Sent to the organizer and members once an open trip has ended.
 */
class TripReviewInvitationNotification extends Notification
{
    public function __construct(
        public string $tripId,
        public string $tripTitle,
    ) {}

    public static function forTrip(Trip $trip): self
    {
        return new self((string) $trip->id, $trip->title);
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
            'title' => "How was \"{$this->tripTitle}\"?",
            'message' => 'Rate the people you travelled with.',
            'url' => route('trips.reviews.index', $this->tripId, absolute: false),
        ];
    }
}
