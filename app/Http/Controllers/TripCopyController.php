<?php

namespace App\Http\Controllers;

use App\Actions\Trips\CopyTrip;
use App\Enums\TripCopyAccess;
use App\Http\Requests\CopyTripRequest;
use App\Models\Trip;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * Copies a trip into the logged-in user's own account. The two GET routes are
 * where guests are sent: logging in or signing up brings them back here, and
 * the public page then opens with its copy dialog showing.
 */
class TripCopyController extends Controller
{
    public function store(CopyTripRequest $request, Trip $trip, CopyTrip $copyTrip): RedirectResponse
    {
        $this->authorize('copy', $trip);

        return $this->copy($request, $trip, TripCopyAccess::PublicPage, $copyTrip);
    }

    public function storeFromShareLink(CopyTripRequest $request, string $token, CopyTrip $copyTrip): RedirectResponse
    {
        $trip = Trip::query()->withShareToken($token)->firstOrFail();

        return $this->copy($request, $trip, TripCopyAccess::ShareLink, $copyTrip);
    }

    public function startFromOpenTrip(Trip $trip): RedirectResponse
    {
        return to_route('open-trips.show', ['trip' => $trip, 'copy' => 1]);
    }

    public function startFromShareLink(string $token): RedirectResponse
    {
        return to_route('shared-trips.show', ['token' => $token, 'copy' => 1]);
    }

    private function copy(CopyTripRequest $request, Trip $trip, TripCopyAccess $access, CopyTrip $copyTrip): RedirectResponse
    {
        $user = $request->user();
        $copy = $copyTrip($trip, $user, TripCopyAccess::for($trip, $user, otherwise: $access), [
            'title' => $request->string('title')->toString(),
            'start_date' => $request->string('start_date')->toString(),
            'travelers' => $request->integer('travelers'),
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Trip copied. This copy is yours to change.'),
        ]);

        return to_route($copy->isRoadTrip() ? 'road-trips.show' : 'trips.show', $copy);
    }
}
