<?php

namespace App\Services\Trips;

use App\Enums\TripReviewRole;
use App\Models\Trip;
use App\Models\TripReview;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Builds the review data shown on profiles, which guests can open. Reports
 * are visible only to the reviewed person (that they reported it) and admins.
 */
class TripReviewPresenter
{
    /**
     * Average rating and number of visible reviews, per user and role.
     * Users without reviews in that role are left out.
     *
     * @param  iterable<int>  $userIds
     * @return array<int, array{average: float, count: int}>
     */
    public function ratings(iterable $userIds, TripReviewRole $role): array
    {
        return TripReview::query()
            ->visible()
            ->where('reviewee_role', $role->value)
            ->whereIn('reviewee_id', collect($userIds)->map(fn (mixed $id): int => (int) $id)->unique()->values()->all())
            ->get(['reviewee_id', 'rating'])
            ->groupBy('reviewee_id')
            ->map(fn (Collection $reviews): array => [
                'average' => round((float) $reviews->avg('rating'), 1),
                'count' => $reviews->count(),
            ])
            ->all();
    }

    /**
     * @return array{average: float, count: int}|null
     */
    public function rating(User $user, TripReviewRole $role): ?array
    {
        return $this->ratings([$user->id], $role)[$user->id] ?? null;
    }

    /**
     * Trip titles are shown only while the trip is still public.
     *
     * @param  Collection<int, TripReview>  $reviews
     * @return list<array<string, mixed>>
     */
    public function reviews(Collection $reviews, ?User $viewer): array
    {
        $reviewers = User::query()->whereIn('id', $reviews->pluck('reviewer_id')->unique()->all())->get()->keyBy('id');
        $trips = Trip::query()->published()->whereIn('id', $reviews->pluck('trip_id')->unique()->values()->all())->get()->keyBy('id');

        return $reviews->map(function (TripReview $review) use ($reviewers, $trips, $viewer): array {
            $reviewer = $reviewers->get($review->reviewer_id);
            $trip = $trips->get($review->trip_id);

            return [
                'id' => (string) $review->id,
                'rating' => $review->rating,
                'comment' => $review->comment,
                'reply' => $review->reply,
                'role_label' => $review->reviewee_role->label(),
                'created_at' => $review->created_at?->toIso8601String(),
                'reviewer' => [
                    'name' => $reviewer?->name ?? 'Former traveler',
                    'avatar' => $reviewer?->avatar,
                ],
                'trip' => $trip === null ? null : ['id' => (string) $trip->id, 'title' => $trip->title],
                'can_reply' => $viewer?->can('reply', $review) ?? false,
                'can_report' => $viewer?->can('report', $review) ?? false,
                'is_reported' => $viewer?->id === $review->reviewee_id && $review->isReported(),
            ];
        })->values()->all();
    }
}
