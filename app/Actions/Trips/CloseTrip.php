<?php

namespace App\Actions\Trips;

use App\Models\Trip;
use App\Models\User;
use Illuminate\Support\Carbon;
use RuntimeException;

/**
 * Closing marks a finished or cancelled trip: it leaves active lists and
 * counts and becomes read-only except for expenses. A published trip keeps
 * its public page but stops taking join requests, and its share link does not
 * work until the trip is reopened.
 */
class CloseTrip
{
    public function __construct(private readonly PublishOpenTrip $publishOpenTrip) {}

    public function close(Trip $trip): void
    {
        if (! $trip->isClosed()) {
            $trip->update(['closed_at' => Carbon::now()]);
        }
    }

    /**
     * Closed trips do not use up the owner's open trip limit, so a published
     * trip needs a free place again before it can reopen.
     */
    public function reopen(Trip $trip, User $owner): void
    {
        if ($trip->isPublic() && ! $trip->isPastTrip() && $this->publishOpenTrip->hasReachedLimit($owner, excluding: $trip)) {
            $limit = PublishOpenTrip::limit();

            throw new RuntimeException(
                "You already have {$limit} active open trips. Unpublish this trip or another one, then reopen it."
            );
        }

        $trip->update(['closed_at' => null]);
    }
}
