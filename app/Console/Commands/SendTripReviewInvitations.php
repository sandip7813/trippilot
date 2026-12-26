<?php

namespace App\Console\Commands;

use App\Models\Trip;
use App\Models\User;
use App\Notifications\TripReviewInvitationNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class SendTripReviewInvitations extends Command
{
    /** Trips that ended longer ago are skipped, e.g. after downtime. */
    private const int DAYS_AFTER_TRIP = 7;

    protected $signature = 'trippilot:send-review-invitations';

    protected $description = 'Ask the people on open trips that just ended to review each other';

    public function handle(): int
    {
        $trips = Trip::query()
            ->pastTrips()
            ->where('end_date', '>=', now()->startOfDay()->subDays(self::DAYS_AFTER_TRIP))
            ->whereNull('review_invites_sent_at')
            ->get()
            ->filter(fn (Trip $trip): bool => $trip->reviewsAreOpen() && $trip->travelerIds() !== []);

        foreach ($trips as $trip) {
            $trip->update(['review_invites_sent_at' => now()]);

            Notification::send(
                User::query()->whereIn('id', [$trip->user_id, ...$trip->travelerIds()])->get(),
                TripReviewInvitationNotification::forTrip($trip),
            );
        }

        $this->components->info("Sent review invitations for {$trips->count()} trip(s).");

        return self::SUCCESS;
    }
}
