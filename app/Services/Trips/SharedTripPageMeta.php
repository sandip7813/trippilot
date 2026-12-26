<?php

namespace App\Services\Trips;

use App\Models\Trip;
use App\Support\PageMeta;
use App\Support\Trips\TripDateRange;
use Illuminate\Support\Carbon;

/**
 * Writes the link-preview text of a shared trip, as shown by WhatsApp and
 * similar apps. The page is kept out of search engines because only people
 * given the link should find it.
 */
class SharedTripPageMeta
{
    /**
     * @param  array<string, mixed>  $overview  SharedTripPresenter::overview() of the same trip
     */
    public function build(Trip $trip, array $overview): PageMeta
    {
        $dates = TripDateRange::format(
            $overview['start_date'] !== null ? Carbon::parse($overview['start_date']) : null,
            $overview['end_date'] !== null ? Carbon::parse($overview['end_date']) : null,
        );

        $summary = $overview['destination'] !== null
            ? "Trip to {$overview['destination']['label']}"
            : 'Trip plan';

        if ($dates !== null) {
            $summary .= ", {$dates}";
        }

        return new PageMeta(
            title: $overview['title'],
            description: "{$summary}. See the plan on ".config('app.name').'.',
            path: route('shared-trips.show', $trip->share_token, absolute: false),
            imageUrl: $overview['cover_image_thumb_url'],
            isIndexable: false,
        );
    }
}
