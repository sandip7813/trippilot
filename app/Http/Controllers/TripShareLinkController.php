<?php

namespace App\Http\Controllers;

use App\Models\Trip;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;

/**
 * Owner-only switch for a trip's view-only link. Turning the link off
 * discards its token, so a link created later has a new address.
 */
class TripShareLinkController extends Controller
{
    public function store(Trip $trip): RedirectResponse
    {
        $this->authorize('share', $trip);

        if (blank($trip->share_token)) {
            $trip->update(['share_token' => Str::random(40)]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Share link is on.')]);

        return back();
    }

    public function destroy(Trip $trip): RedirectResponse
    {
        $this->authorize('manageShareLink', $trip);

        $trip->update(['share_token' => null]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Share link turned off. The old link no longer works.')]);

        return back();
    }
}
