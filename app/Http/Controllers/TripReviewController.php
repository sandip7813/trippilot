<?php

namespace App\Http\Controllers;

use App\Actions\Trips\SaveTripReview;
use App\Http\Requests\ReplyToTripReviewRequest;
use App\Http\Requests\ReportTripReviewRequest;
use App\Http\Requests\SaveTripReviewRequest;
use App\Models\Trip;
use App\Models\TripReview;
use App\Models\User;
use App\Notifications\TripReviewReplyNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class TripReviewController extends Controller
{
    /**
     * The people the logged-in traveler can review for this trip: its members
     * for the organizer, the organizer for a member.
     */
    public function index(Request $request, Trip $trip): Response
    {
        $this->authorize('review', $trip);

        $viewer = $request->user();
        $people = User::query()->whereIn('id', $trip->revieweeIdsFor($viewer))->get();
        $reviews = TripReview::query()
            ->where('trip_id', (string) $trip->id)
            ->where('reviewer_id', $viewer->id)
            ->get()
            ->keyBy('reviewee_id');

        return Inertia::render('Trips/Reviews', [
            'trip' => [
                'id' => (string) $trip->id,
                'title' => $trip->title,
                'can_view' => $viewer->can('view', $trip),
            ],
            'people' => $people->map(function (User $person) use ($trip, $viewer, $reviews): array {
                $review = $reviews->get($person->id);

                return [
                    'id' => $person->id,
                    'name' => $person->name,
                    'avatar' => $person->avatar,
                    'is_organizer' => $trip->isOwnedBy($person),
                    'can_view_profile' => $viewer->can('viewProfile', $person),
                    'review' => $review === null ? null : [
                        'id' => (string) $review->id,
                        'rating' => $review->rating,
                        'comment' => $review->comment,
                        'reply' => $review->reply,
                        'is_hidden' => $review->isHidden(),
                    ],
                ];
            })->values(),
        ]);
    }

    public function store(SaveTripReviewRequest $request, Trip $trip, User $reviewee, SaveTripReview $saveTripReview): RedirectResponse
    {
        try {
            $saveTripReview($trip, $request->user(), $reviewee, $request->integer('rating'), $request->validated('comment'));
        } catch (RuntimeException $exception) {
            return back()->withErrors(['review' => $exception->getMessage()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Review saved.')]);

        return back();
    }

    public function destroy(TripReview $review): RedirectResponse
    {
        $this->authorize('delete', $review);

        $review->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Review deleted.')]);

        return back();
    }

    /**
     * Posts or changes the reviewed person's one public reply. An empty
     * reply removes it.
     */
    public function reply(ReplyToTripReviewRequest $request, TripReview $review): RedirectResponse
    {
        $isFirstReply = $review->reply === null;
        $reply = $request->validated('reply');

        $review->update(['reply' => $reply, 'replied_at' => $reply === null ? null : now()]);

        if ($isFirstReply && $reply !== null) {
            User::query()->find($review->reviewer_id)
                ?->notify(TripReviewReplyNotification::forReview($review, $request->user()));
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $reply === null ? __('Reply removed.') : __('Reply saved.'),
        ]);

        return back();
    }

    public function report(ReportTripReviewRequest $request, TripReview $review): RedirectResponse
    {
        $review->update([
            'reported_at' => now(),
            'report_reason' => $request->validated('reason'),
            'report_message' => $request->validated('message'),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Thanks — our team will check this review.')]);

        return back();
    }
}
