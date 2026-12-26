<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePackingItemRequest;
use App\Models\Trip;
use App\Services\Trips\TripPackingList;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Changes to the logged-in traveler's own packing checklist for a trip.
 */
class TripPackingController extends Controller
{
    public function __construct(private readonly TripPackingList $packingList) {}

    public function store(StorePackingItemRequest $request, Trip $trip): RedirectResponse
    {
        $this->packingList->add($trip, $request->user(), $request->string('label')->toString());

        return back();
    }

    public function update(Request $request, Trip $trip, string $item): RedirectResponse
    {
        $this->authorize('managePacking', $trip);
        $request->validate(['is_packed' => ['required', 'boolean']]);
        $this->ensureOnList($request, $trip, $item);

        $this->packingList->setPacked($trip, $request->user(), $item, $request->boolean('is_packed'));

        return back();
    }

    public function destroy(Request $request, Trip $trip, string $item): RedirectResponse
    {
        $this->authorize('managePacking', $trip);
        $this->ensureOnList($request, $trip, $item);

        $this->packingList->remove($trip, $request->user(), $item);

        return back();
    }

    private function ensureOnList(Request $request, Trip $trip, string $item): void
    {
        $ids = array_column($this->packingList->items($trip, $request->user()), 'id');

        abort_unless(in_array($item, $ids, true), 404);
    }
}
