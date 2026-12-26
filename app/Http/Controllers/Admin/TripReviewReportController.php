<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TripReview;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Moderation queue for reviews that the reviewed person reported.
 */
class TripReviewReportController extends Controller
{
    private const int HIDDEN_LIMIT = 50;

    public function index(): Response
    {
        $this->authorize('moderate', TripReview::class);

        $reported = TripReview::query()->awaitingModeration()->orderBy('reported_at')->get();
        $hidden = TripReview::query()->whereNotNull('hidden_at')->orderByDesc('hidden_at')->limit(self::HIDDEN_LIMIT)->get();

        $users = User::query()
            ->whereIn('id', $reported->concat($hidden)->flatMap(fn (TripReview $review): array => [$review->reviewer_id, $review->reviewee_id])->unique()->all())
            ->get()
            ->keyBy('id');

        return Inertia::render('admin/review-reports/Index', [
            'reported' => $this->forFrontend($reported, $users),
            'hidden' => $this->forFrontend($hidden, $users),
        ]);
    }

    public function hide(Request $request, TripReview $review): RedirectResponse
    {
        $this->authorize('moderate', TripReview::class);

        $review->update([
            'hidden_at' => now(),
            'hidden_by' => $request->user()->id,
            'report_resolved_at' => now(),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Review hidden.')]);

        return back();
    }

    /**
     * Keeps the review up: dismisses its report, or shows it again if it was
     * hidden.
     */
    public function keep(TripReview $review): RedirectResponse
    {
        $this->authorize('moderate', TripReview::class);

        $review->update(['hidden_at' => null, 'hidden_by' => null, 'report_resolved_at' => now()]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Review kept on the profile.')]);

        return back();
    }

    /**
     * @param  Collection<int, TripReview>  $reviews
     * @param  Collection<int, User>  $users
     * @return list<array<string, mixed>>
     */
    private function forFrontend(Collection $reviews, Collection $users): array
    {
        return $reviews->map(fn (TripReview $review): array => [
            'id' => (string) $review->id,
            'rating' => $review->rating,
            'comment' => $review->comment,
            'reply' => $review->reply,
            'reviewer_name' => $users->get($review->reviewer_id)?->name ?? 'Former traveler',
            'reviewee_id' => $review->reviewee_id,
            'reviewee_name' => $users->get($review->reviewee_id)?->name ?? 'Former traveler',
            'report_reason' => $review->report_reason,
            'report_message' => $review->report_message,
            'reported_at' => $review->reported_at?->toIso8601String(),
        ])->values()->all();
    }
}
