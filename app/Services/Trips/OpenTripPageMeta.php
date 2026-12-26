<?php

namespace App\Services\Trips;

use App\Enums\TripStatus;
use App\Models\Trip;
use App\Support\PageMeta;
use App\Support\Trips\TripDateRange;
use Illuminate\Support\Carbon;

/**
 * Writes the search and link-preview text of an open trip. Works only from
 * OpenTripPresenter's whitelisted overview, so owner-only data cannot leak.
 */
class OpenTripPageMeta
{
    /**
     * @param  array<string, mixed>  $overview  OpenTripPresenter::overview() or card() of the same trip
     */
    public function build(Trip $trip, array $overview): PageMeta
    {
        $start = $overview['start_date'] !== null ? Carbon::parse($overview['start_date']) : null;
        $end = $overview['end_date'] !== null ? Carbon::parse($overview['end_date']) : null;
        $dates = TripDateRange::format($start, $end);

        return new PageMeta(
            title: $dates === null ? $overview['title'] : "{$overview['title']}: {$dates}",
            description: $this->description($overview, $start, $end, $dates),
            path: route('open-trips.show', $trip, absolute: false),
            imageUrl: $overview['cover_image_thumb_url'],
            isIndexable: $trip->status !== TripStatus::Archived && ! $trip->isClosed(),
        );
    }

    /**
     * @param  array<string, mixed>  $overview
     */
    private function description(array $overview, ?Carbon $start, ?Carbon $end, ?string $dates): string
    {
        $isJoinable = $overview['is_joinable'];
        $seatsLeft = $overview['group']['seats_left'];

        $trip = $start !== null && $end !== null
            ? ((int) $start->diffInDays($end) + 1).'-day group trip'
            : 'group trip';

        if ($overview['destination'] !== null) {
            $trip .= " to {$overview['destination']['label']}";
        }

        if ($dates !== null) {
            $trip .= ", {$dates}";
        }

        $sentences = [($isJoinable ? 'Join this ' : 'See this ').$trip.'.'];

        if ($isJoinable && $seatsLeft !== null) {
            $sentences[] = $seatsLeft === 1 ? '1 seat left.' : "{$seatsLeft} seats left.";
        }

        $sentences[] = $isJoinable
            ? 'View the details and request to join on '.config('app.name').'.'
            : 'View the trip details on '.config('app.name').'.';

        return implode(' ', $sentences);
    }
}
