<?php

namespace App\Http\Controllers;

use App\Models\Trip;
use App\Services\Trips\SharedTripPageMeta;
use App\Services\Trips\SharedTripPresenter;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Read-only trip page for anyone holding its share link, unavailable while
 * the trip is closed. Reachable by
 * guests, so the response must go through SharedTripPresenter's whitelist,
 * never Trip::toFrontend().
 */
class SharedTripController extends Controller
{
    public function __invoke(string $token, SharedTripPresenter $presenter, SharedTripPageMeta $pageMeta): Response
    {
        $trip = Trip::query()->withShareToken($token)->firstOrFail();
        $overview = $presenter->overview($trip);

        return Inertia::render('SharedTrips/Show', [
            'head' => $pageMeta->build($trip, $overview)->toHead(),
            'token' => $token,
            'trip' => $overview,
        ]);
    }
}
