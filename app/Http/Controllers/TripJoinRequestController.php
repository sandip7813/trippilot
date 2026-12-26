<?php

namespace App\Http\Controllers;

use App\Actions\Trips\DecideTripJoinRequest;
use App\Actions\Trips\SubmitTripJoinRequest;
use App\Actions\Trips\WithdrawTripJoinRequest;
use App\Enums\TripReviewRole;
use App\Http\Requests\SubmitTripJoinRequestRequest;
use App\Models\Trip;
use App\Models\TripJoinRequest;
use App\Models\User;
use App\Services\Trips\PendingJoinRequests;
use App\Services\Trips\TripReviewPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class TripJoinRequestController extends Controller
{
    /**
     * The owner's queue of join requests for this trip.
     */
    public function index(Trip $trip, TripReviewPresenter $reviewPresenter): Response
    {
        $this->authorize('manageJoinRequests', $trip);

        $requests = TripJoinRequest::query()
            ->where('trip_id', (string) $trip->id)
            ->orderByDesc('created_at')
            ->get();

        $requesters = User::query()->whereIn('id', $requests->pluck('user_id')->unique()->all())->get()->keyBy('id');

        return Inertia::render('Trips/JoinRequests', [
            'trip' => $this->tripForFrontend($trip),
            'requests' => $this->requestsForFrontend(
                $requests,
                $requesters,
                $reviewPresenter->ratings($requesters->keys(), TripReviewRole::Member),
                request()->user(),
            ),
        ]);
    }

    /**
     * Everyone waiting for an answer, across all of the user's trips.
     */
    public function pending(Request $request, PendingJoinRequests $pendingJoinRequests, TripReviewPresenter $reviewPresenter): Response
    {
        $groups = $pendingJoinRequests->byTrip($request->user());
        $requesters = User::query()
            ->whereIn('id', $groups->flatMap(fn (array $group): Collection => $group['requests']->pluck('user_id'))->unique()->all())
            ->get()
            ->keyBy('id');
        $ratings = $reviewPresenter->ratings($requesters->keys(), TripReviewRole::Member);

        return Inertia::render('Trips/PendingJoinRequests', [
            'groups' => $groups->map(fn (array $group): array => [
                'trip' => $this->tripForFrontend($group['trip']),
                'requests' => $this->requestsForFrontend($group['requests'], $requesters, $ratings, $request->user()),
            ]),
        ]);
    }

    public function store(SubmitTripJoinRequestRequest $request, Trip $trip, SubmitTripJoinRequest $submitTripJoinRequest): RedirectResponse
    {
        try {
            $submitTripJoinRequest($trip, $request->user(), $request->validated());
        } catch (RuntimeException $exception) {
            return back()->withErrors(['join' => $exception->getMessage()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Request sent. The organizer will review it.')]);

        return back();
    }

    public function destroy(Trip $trip, TripJoinRequest $joinRequest, WithdrawTripJoinRequest $withdrawTripJoinRequest): RedirectResponse
    {
        abort_unless((string) $joinRequest->trip_id === (string) $trip->id, 404);

        try {
            $withdrawTripJoinRequest($joinRequest, request()->user());
        } catch (RuntimeException $exception) {
            return back()->withErrors(['join' => $exception->getMessage()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Request withdrawn.')]);

        return back();
    }

    public function accept(Trip $trip, TripJoinRequest $joinRequest, DecideTripJoinRequest $decideTripJoinRequest): RedirectResponse
    {
        $this->authorize('manageJoinRequests', $trip);
        abort_unless((string) $joinRequest->trip_id === (string) $trip->id, 404);

        try {
            $decideTripJoinRequest->accept($trip, $joinRequest, request()->user());
        } catch (RuntimeException $exception) {
            return back()->withErrors(['join' => $exception->getMessage()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Request accepted.')]);

        return back();
    }

    public function decline(Trip $trip, TripJoinRequest $joinRequest, DecideTripJoinRequest $decideTripJoinRequest): RedirectResponse
    {
        $this->authorize('manageJoinRequests', $trip);
        abort_unless((string) $joinRequest->trip_id === (string) $trip->id, 404);

        try {
            $decideTripJoinRequest->decline($trip, $joinRequest, request()->user());
        } catch (RuntimeException $exception) {
            return back()->withErrors(['join' => $exception->getMessage()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Request declined.')]);

        return back();
    }

    /**
     * @return array{id: string, title: string, start_date: string|null, end_date: string|null, max_group_size: int|null, seats_left: int|null}
     */
    private function tripForFrontend(Trip $trip): array
    {
        return [
            'id' => (string) $trip->id,
            'title' => $trip->title,
            'start_date' => $trip->start_date?->toDateString(),
            'end_date' => $trip->end_date?->toDateString(),
            'max_group_size' => $trip->maxGroupSize(),
            'seats_left' => $trip->maxGroupSize() !== null
                ? max(0, $trip->maxGroupSize() - $trip->acceptedMemberCount())
                : null,
        ];
    }

    /**
     * @param  Collection<int, TripJoinRequest>  $requests
     * @param  Collection<int, User>  $requesters
     * @param  array<int, array{average: float, count: int}>  $ratings
     * @return list<array<string, mixed>>
     */
    private function requestsForFrontend(Collection $requests, Collection $requesters, array $ratings, User $viewer): array
    {
        return $requests->map(function (TripJoinRequest $request) use ($requesters, $ratings, $viewer): array {
            $requester = $requesters->get($request->user_id);

            return [
                'id' => (string) $request->id,
                'status' => $request->status->value,
                'status_label' => $request->status->label(),
                'travelers_count' => $request->travelers_count,
                'phone' => $request->status->value === 'accepted' ? $request->phone : null,
                'message' => $request->message,
                'requester_name' => $requester?->name ?? 'Deleted user',
                'requester_avatar' => $requester?->avatar,
                'requester_rating' => $ratings[$request->user_id] ?? null,
                'requester_profile_id' => $requester !== null && $viewer->can('viewProfile', $requester) ? $requester->id : null,
                'created_at' => $request->created_at?->toIso8601String(),
            ];
        })->values()->all();
    }
}
