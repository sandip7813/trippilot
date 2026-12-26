<?php

namespace App\Http\Controllers;

use App\Models\TripReview;
use App\Models\User;
use App\Services\Trips\TravelerProfilePresenter;
use App\Services\Trips\TripReviewPresenter;
use App\Support\PageMeta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * A traveler's profile and reviews. Guests can open organizers' profiles, so
 * every prop must come from the presenters' whitelists.
 */
class TravelerProfileController extends Controller
{
    public function show(Request $request, User $user, TravelerProfilePresenter $profilePresenter, TripReviewPresenter $reviewPresenter): Response
    {
        $viewer = $request->user();

        // A private profile looks the same as one that does not exist.
        abort_unless(Gate::forUser($viewer)->allows('viewProfile', $user), 404);

        $reviews = TripReview::query()
            ->visible()
            ->where('reviewee_id', $user->id)
            ->orderByDesc('created_at')
            ->paginate(10);

        $reviews->setCollection(collect($reviewPresenter->reviews(collect($reviews->items()), $viewer)));

        return Inertia::render('Travelers/Show', [
            'head' => (new PageMeta(
                title: $user->name,
                description: "{$user->name}'s trips and reviews.",
                path: route('travelers.show', $user, absolute: false),
                isIndexable: false,
            ))->toHead(),
            'traveler' => $profilePresenter->profile($user),
            'upcomingTrips' => $profilePresenter->upcomingTrips($user),
            'reviews' => $reviews,
            'isOwnProfile' => $viewer?->id === $user->id,
            'isPublicProfile' => $user->hasPublicProfile(),
        ]);
    }
}
