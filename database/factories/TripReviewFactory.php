<?php

namespace Database\Factories;

use App\Enums\TripReviewRole;
use App\Models\Trip;
use App\Models\TripReview;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TripReview>
 */
class TripReviewFactory extends Factory
{
    protected $model = TripReview::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'trip_id' => fn (): string => (string) Trip::factory()->openTrip()->create()->id,
            'reviewer_id' => User::factory(),
            'reviewee_id' => User::factory(),
            'reviewee_role' => TripReviewRole::Organizer,
            'rating' => 4,
            'comment' => fake()->sentence(),
        ];
    }

    public function about(User $reviewee, TripReviewRole $role = TripReviewRole::Organizer): static
    {
        return $this->state(fn (): array => ['reviewee_id' => $reviewee->id, 'reviewee_role' => $role]);
    }

    public function by(User $reviewer): static
    {
        return $this->state(fn (): array => ['reviewer_id' => $reviewer->id]);
    }

    public function forTrip(Trip $trip): static
    {
        return $this->state(fn (): array => ['trip_id' => (string) $trip->id]);
    }

    public function reported(): static
    {
        return $this->state(fn (): array => ['reported_at' => now(), 'report_reason' => 'untrue']);
    }

    public function hidden(): static
    {
        return $this->state(fn (): array => ['hidden_at' => now()]);
    }
}
