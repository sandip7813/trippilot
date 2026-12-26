<?php

namespace App\Enums;

use App\Models\Trip;
use App\Models\User;

/**
 * How much of a trip a person may take into their own copy. Each case matches
 * what that person can already see, so copying never reveals anything new.
 */
enum TripCopyAccess
{
    /** The owner, or someone invited as an editor or viewer. */
    case Full;

    /** Anyone holding the view-only share link (see SharedTripPresenter). */
    case ShareLink;

    /** Anyone looking at an open trip's public page (see OpenTripPresenter). */
    case PublicPage;

    public static function for(Trip $trip, User $user, self $otherwise): self
    {
        return $trip->isViewableBy($user) && ! $trip->isMember($user)
            ? self::Full
            : $otherwise;
    }

    public function includesItinerary(Trip $trip): bool
    {
        return $this !== self::PublicPage || $trip->sharesItineraryWithMembers();
    }

    public function includesStops(): bool
    {
        return $this !== self::PublicPage;
    }
}
