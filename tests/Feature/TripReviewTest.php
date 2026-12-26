<?php

use App\Actions\Trips\RemoveTripCollaborator;
use App\Enums\TripCollaboratorRole;
use App\Enums\TripReviewRole;
use App\Models\Trip;
use App\Models\TripReview;
use App\Models\User;
use App\Notifications\TripReviewInvitationNotification;
use App\Notifications\TripReviewReceivedNotification;
use App\Notifications\TripReviewReplyNotification;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    skipUnlessMongoDbAvailable();

    Trip::query()->whereNotNull('_id')->delete();
    TripReview::query()->whereNotNull('_id')->delete();
    Notification::fake();

    $this->organizer = User::factory()->create();
    $this->member = User::factory()->create();
});

/**
 * @param  array<string, mixed>  $attributes
 */
function endedOpenTrip(array $attributes = []): Trip
{
    return Trip::factory()
        ->forUser(test()->organizer)
        ->openTrip()
        ->withCollaborator(test()->member, TripCollaboratorRole::Member)
        ->create(['start_date' => today()->subDays(4), 'end_date' => today()->subDay(), ...$attributes]);
}

test('a member and the organizer review each other after the trip', function () {
    $trip = endedOpenTrip();

    $this->actingAs($this->member)
        ->put(route('trips.reviews.store', [$trip, $this->organizer]), ['rating' => 5, 'comment' => 'Well planned.'])
        ->assertSessionHasNoErrors();
    $this->actingAs($this->organizer)
        ->put(route('trips.reviews.store', [$trip, $this->member]), ['rating' => 4])
        ->assertSessionHasNoErrors();

    $ofOrganizer = TripReview::query()->where('reviewee_id', $this->organizer->id)->sole();
    $ofMember = TripReview::query()->where('reviewee_id', $this->member->id)->sole();

    expect($ofOrganizer)
        ->rating->toBe(5)
        ->comment->toBe('Well planned.')
        ->reviewee_role->toBe(TripReviewRole::Organizer)
        ->and($ofMember)->rating->toBe(4)->comment->toBeNull()->reviewee_role->toBe(TripReviewRole::Member);

    Notification::assertSentTo($this->organizer, TripReviewReceivedNotification::class);
    Notification::assertSentTo($this->member, TripReviewReceivedNotification::class);
});

test('reviewing the same person again changes the first review', function () {
    $trip = endedOpenTrip();

    foreach ([2, 5] as $rating) {
        $this->actingAs($this->member)->put(route('trips.reviews.store', [$trip, $this->organizer]), ['rating' => $rating]);
    }

    expect(TripReview::query()->sole()->rating)->toBe(5);
    Notification::assertSentToTimes($this->organizer, TripReviewReceivedNotification::class, 1);
});

test('nobody can review before the trip has ended or when it was cancelled', function (array $attributes) {
    $trip = endedOpenTrip($attributes);

    $this->actingAs($this->member)->get(route('trips.reviews.index', $trip))->assertForbidden();
    $this->put(route('trips.reviews.store', [$trip, $this->organizer]), ['rating' => 1])->assertForbidden();
})->with([
    'last day of the trip' => fn () => ['end_date' => today()],
    'closed before it started' => fn () => ['closed_at' => today()->subDays(6)],
]);

test('only the organizer and members can review, and only each other', function () {
    $viewer = User::factory()->create();
    $otherMember = User::factory()->create();
    $trip = Trip::factory()
        ->forUser($this->organizer)
        ->openTrip()
        ->withCollaborator($this->member, TripCollaboratorRole::Member)
        ->withCollaborator($otherMember, TripCollaboratorRole::Member)
        ->withCollaborator($viewer, TripCollaboratorRole::Viewer)
        ->create(['start_date' => today()->subDays(4), 'end_date' => today()->subDay()]);

    $review = fn (User $reviewer, User $reviewee) => $this->actingAs($reviewer)
        ->put(route('trips.reviews.store', [$trip, $reviewee]), ['rating' => 1]);

    $review(User::factory()->create(), $this->organizer)->assertForbidden();
    $review($viewer, $this->organizer)->assertForbidden();
    $review($this->member, $otherMember)->assertForbidden();
    $review($this->organizer, $viewer)->assertForbidden();
    $review($this->organizer, $this->organizer)->assertForbidden();

    expect(TripReview::query()->count())->toBe(0);
});

test('a member removed after the trip can still review the organizer', function () {
    $trip = endedOpenTrip();

    app(RemoveTripCollaborator::class)($trip, $this->member->email);

    $this->actingAs($this->member)
        ->put(route('trips.reviews.store', [$trip, $this->organizer]), ['rating' => 1])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    expect(TripReview::query()->count())->toBe(1);
});

test('a member removed before the trip ended cannot review', function () {
    $trip = endedOpenTrip(['end_date' => today()->addDay()]);

    app(RemoveTripCollaborator::class)($trip, $this->member->email);
    $trip->update(['end_date' => today()->subDay()]);

    $this->actingAs($this->member)->put(route('trips.reviews.store', [$trip, $this->organizer]), ['rating' => 1])->assertForbidden();
});

test('a review needs one to five stars', function (mixed $rating) {
    $trip = endedOpenTrip();

    $this->actingAs($this->member)
        ->put(route('trips.reviews.store', [$trip, $this->organizer]), ['rating' => $rating])
        ->assertSessionHasErrors('rating');
})->with([null, 0, 6]);

test('the review page lists who can be reviewed with the review already written', function () {
    $trip = endedOpenTrip();
    TripReview::factory()->forTrip($trip)->by($this->member)->about($this->organizer)->create(['rating' => 3]);

    $this->actingAs($this->member)->get(route('trips.reviews.index', $trip))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Trips/Reviews')
            ->has('people', 1)
            ->where('people.0.name', $this->organizer->name)
            ->where('people.0.review.rating', 3)
            ->missing('people.0.email'));
});

test('only the reviewed person can reply, and the reviewer is told once', function () {
    $review = TripReview::factory()->by($this->member)->about($this->organizer)->create();

    $this->actingAs($this->member)->put(route('reviews.reply', $review), ['reply' => 'Mine'])->assertForbidden();

    $this->actingAs($this->organizer)->put(route('reviews.reply', $review), ['reply' => 'Thank you!'])->assertSessionHasNoErrors();
    $this->put(route('reviews.reply', $review), ['reply' => 'Thank you so much!']);
    expect($review->fresh()->reply)->toBe('Thank you so much!');

    $this->put(route('reviews.reply', $review), ['reply' => '']);
    expect($review->fresh())->reply->toBeNull()->replied_at->toBeNull();

    Notification::assertSentToTimes($this->member, TripReviewReplyNotification::class, 1);
});

test('only the author can delete a review', function () {
    $review = TripReview::factory()->by($this->member)->about($this->organizer)->create();

    $this->actingAs($this->organizer)->delete(route('reviews.destroy', $review))->assertForbidden();
    $this->actingAs($this->member)->delete(route('reviews.destroy', $review))->assertRedirect();

    expect(TripReview::query()->count())->toBe(0);
});

test('an admin hides a reported review and it leaves the profile and rating', function () {
    $trip = endedOpenTrip();
    $review = TripReview::factory()->forTrip($trip)->by($this->member)->about($this->organizer)->create(['rating' => 1]);

    $this->actingAs($this->member)->post(route('reviews.report', $review), ['reason' => 'untrue'])->assertForbidden();
    $this->actingAs($this->organizer)->post(route('reviews.report', $review), ['reason' => 'untrue'])->assertSessionHasNoErrors();
    $this->post(route('admin.review-reports.hide', $review))->assertForbidden();

    $this->actingAs(User::factory()->admin()->create())->get(route('admin.review-reports.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page->has('reported', 1)->has('hidden', 0));
    $this->post(route('admin.review-reports.hide', $review))->assertRedirect();
    $this->get(route('admin.review-reports.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page->has('reported', 0)->has('hidden', 1));

    $this->get(route('travelers.show', $this->organizer))
        ->assertInertia(fn (AssertableInertia $page) => $page->has('reviews.data', 0)->where('traveler.organizer_rating', null));

    // The author can neither rewrite it nor delete it to post it again.
    $this->actingAs($this->member)->put(route('trips.reviews.store', [$trip, $this->organizer]), ['rating' => 1])->assertSessionHasErrors('review');
    $this->delete(route('reviews.destroy', $review))->assertForbidden();
});

test('a review kept by an admin can be reported again only after it changes', function () {
    $trip = endedOpenTrip();
    $review = TripReview::factory()->forTrip($trip)->by($this->member)->about($this->organizer)->reported()->create(['rating' => 1]);

    $this->actingAs(User::factory()->admin()->create())->post(route('admin.review-reports.keep', $review));
    $this->actingAs($this->organizer)->post(route('reviews.report', $review), ['reason' => 'untrue'])->assertForbidden();

    $this->actingAs($this->member)->put(route('trips.reviews.store', [$trip, $this->organizer]), ['rating' => 1, 'comment' => 'New text']);
    $this->actingAs($this->organizer)->post(route('reviews.report', $review), ['reason' => 'untrue'])->assertRedirect()->assertSessionHasNoErrors();
});

test('everyone on a trip that just ended is invited once', function () {
    endedOpenTrip();
    endedOpenTrip(['start_date' => today()->subDays(40), 'end_date' => today()->subDays(30)]);
    endedOpenTrip(['end_date' => today()]);

    $this->artisan('trippilot:send-review-invitations')->assertSuccessful();
    $this->artisan('trippilot:send-review-invitations')->assertSuccessful();

    Notification::assertSentToTimes($this->organizer, TripReviewInvitationNotification::class, 1);
    Notification::assertSentToTimes($this->member, TripReviewInvitationNotification::class, 1);
});

test('moving the end date after invitations went out does not block reviews', function () {
    $trip = endedOpenTrip(['review_invites_sent_at' => now(), 'end_date' => today()->addMonth()]);

    $this->actingAs($this->member)->get(route('trips.reviews.index', $trip))->assertOk();
});
