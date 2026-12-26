<?php

namespace App\Http\Controllers;

use App\Actions\Trips\CloseTrip;
use App\Models\Trip;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use RuntimeException;

class TripClosureController extends Controller
{
    public function close(Trip $trip, CloseTrip $closeTrip): RedirectResponse
    {
        $this->authorize('close', $trip);

        $closeTrip->close($trip);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Trip closed. You can reopen it any time.')]);

        return back();
    }

    public function reopen(Trip $trip, CloseTrip $closeTrip): RedirectResponse
    {
        $this->authorize('close', $trip);

        try {
            $closeTrip->reopen($trip, request()->user());
        } catch (RuntimeException $exception) {
            return back()->withErrors(['reopen' => $exception->getMessage()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Trip reopened.')]);

        return back();
    }
}
