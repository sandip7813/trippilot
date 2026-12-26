<?php

use App\Enums\TripCollaboratorRole;
use App\Enums\TripJoinRequestStatus;
use App\Enums\TripReviewRole;
use App\Models\Trip;
use App\Models\TripJoinRequest;
use App\Models\TripReview;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    skipUnlessMongoDbAvailable();

    Trip::query()->whereNotNull('_id')->delete();
    TripJoinRequest::query()->whereNotNull('_id')->delete();
    TripReview::query()->whereNotNull('_id')->delete();
});

test('a guest sees an organizer profile without private details', function () {
    $organizer = User::factory()->create([
        'first_name' => 'Asha',
        'last_name' => 'Roy',
        'bio' => 'Weekend trekker.',
        'mobile_number' => '9876543210',
        'travel_preferences' => ['home_city' => ['label' => 'Siliguri, India', 'lat' => 26.7, 'lng' => 88.4]],
    ]);
    Trip::factory()->forUser($organizer)->openTrip()->create(['title' => 'Sandakphu trek']);
    Trip::factory()->forUser($organizer)->create(['title' => 'Secret family trip']);
    $reviewer = User::factory()->create();
    TripReview::factory()->by($reviewer)->about($organizer)->create(['rating' => 5]);
    TripReview::factory()->about($organizer)->create(['rating' => 4]);
    TripReview::factory()->about($organizer, TripReviewRole::Member)->create(['rating' => 1]);

    $this->get(route('travelers.show', $organizer))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Travelers/Show')
            ->where('traveler.name', 'Asha Roy')
            ->where('traveler.bio', 'Weekend trekker.')
            ->where('traveler.organizer_rating', ['average' => 4.5, 'count' => 2])
            ->where('traveler.member_rating.count', 1)
            ->has('upcomingTrips', 1)
            ->has('reviews.data', 3)
            ->where('reviews.data.0.can_reply', false))
        ->assertSee('noindex', false)
        ->assertDontSee($organizer->email)
        ->assertDontSee($reviewer->email)
        ->assertDontSee('9876543210')
        ->assertDontSee('Siliguri')
        ->assertDontSee('Secret family trip');
});

test('a review names its trip only while the trip is public', function () {
    $organizer = User::factory()->create();
    $trip = Trip::factory()->forUser($organizer)->openTrip()->create(['title' => 'Goa ride']);
    Trip::factory()->forUser($organizer)->openTrip()->create();
    TripReview::factory()->forTrip($trip)->about($organizer)->create();

    $reviewTrip = fn (?string $title) => $this->get(route('travelers.show', $organizer))
        ->assertInertia(fn (AssertableInertia $page) => $title === null
            ? $page->where('reviews.data.0.trip', null)
            : $page->where('reviews.data.0.trip.title', $title));

    $reviewTrip('Goa ride');
    $trip->update(['visibility' => 'private']);
    $reviewTrip(null);
});

test('a private profile is hidden from guests and other travelers', function () {
    $traveler = User::factory()->create();
    $organizer = User::factory()->create();

    // Sharing a trip with someone's email does not open their profile.
    Trip::factory()->forUser($organizer)->withCollaborator($traveler, TripCollaboratorRole::Viewer)->create();

    $this->get(route('travelers.show', $traveler))->assertNotFound();
    $this->actingAs($organizer)->get(route('travelers.show', $traveler))->assertNotFound();
    $this->actingAs($traveler)->get(route('travelers.show', $traveler))->assertOk();
    $this->actingAs(User::factory()->admin()->create())->get(route('travelers.show', $traveler))->assertOk();
});

test('an organizer sees the profile of a member or of someone asking to join', function (TripJoinRequestStatus|TripCollaboratorRole $link, bool $isVisible) {
    $traveler = User::factory()->create();
    $organizer = User::factory()->create();
    $trip = Trip::factory()->forUser($organizer)->openTrip();
    $trip = $link instanceof TripCollaboratorRole ? $trip->withCollaborator($traveler, $link)->create() : $trip->create();

    if ($link instanceof TripJoinRequestStatus) {
        TripJoinRequest::factory()->create(['trip_id' => (string) $trip->id, 'user_id' => $traveler->id, 'status' => $link]);
    }

    $this->actingAs($organizer)->get(route('travelers.show', $traveler))->assertStatus($isVisible ? 200 : 404);
    $this->actingAs(User::factory()->create())->get(route('travelers.show', $traveler))->assertNotFound();
})->with([
    'member' => [TripCollaboratorRole::Member, true],
    'pending request' => [TripJoinRequestStatus::Pending, true],
    'declined request' => [TripJoinRequestStatus::Declined, false],
]);

test('the organizer sees a requester rating and profile link in the join requests', function () {
    $traveler = User::factory()->create();
    $organizer = User::factory()->create();
    $trip = Trip::factory()->forUser($organizer)->openTrip()->create();
    TripJoinRequest::factory()->create(['trip_id' => (string) $trip->id, 'user_id' => $traveler->id, 'status' => TripJoinRequestStatus::Pending]);
    TripReview::factory()->about($traveler, TripReviewRole::Member)->create(['rating' => 5]);

    $this->actingAs($organizer)->get(route('trips.join-requests.index', $trip))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('requests.0.requester_rating', ['average' => 5, 'count' => 1])
            ->where('requests.0.requester_profile_id', $traveler->id));
});

test('the open trip page shows the organizer rating', function () {
    $organizer = User::factory()->create();
    $trip = Trip::factory()->forUser($organizer)->openTrip()->create();
    TripReview::factory()->about($organizer)->create(['rating' => 3]);

    $this->get(route('open-trips.show', $trip))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('trip.organizer.id', $organizer->id)
            ->where('trip.organizer.rating.count', 1)
            ->where('canReview', false));
});

test('deleting an account removes reviews about it and keeps the ones it wrote without a name', function () {
    $leaving = User::factory()->create(['first_name' => 'Gone', 'last_name' => 'Person']);
    $organizer = User::factory()->create();
    Trip::factory()->forUser($organizer)->openTrip()->create();
    TripReview::factory()->about($leaving)->create();
    TripReview::factory()->by($leaving)->about($organizer)->create();

    $leaving->delete();

    expect(TripReview::query()->where('reviewee_id', $leaving->id)->exists())->toBeFalse();
    $this->get(route('travelers.show', $organizer))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('reviews.data.0.reviewer.name', 'Former traveler'));
});
