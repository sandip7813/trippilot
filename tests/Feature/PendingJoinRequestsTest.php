<?php

use App\Enums\TripJoinRequestStatus;
use App\Models\Trip;
use App\Models\TripJoinRequest;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    skipUnlessMongoDbAvailable();

    Trip::query()->whereNotNull('_id')->delete();
    TripJoinRequest::query()->whereNotNull('_id')->delete();

    $this->organizer = User::factory()->create();
});

/**
 * @param  array<string, mixed>  $attributes
 */
function tripWithRequests(int $count, array $attributes = []): Trip
{
    $trip = Trip::factory()->forUser(test()->organizer)->openTrip()->create([
        'start_date' => today()->addDays(10),
        'end_date' => today()->addDays(12),
        ...$attributes,
    ]);
    TripJoinRequest::factory()->count($count)->forTrip($trip)->create();

    return $trip;
}

test('waiting requests from every trip are shown together, soonest trip first', function () {
    tripWithRequests(1, ['title' => 'Later trip', 'start_date' => today()->addDays(30), 'end_date' => today()->addDays(32)]);
    tripWithRequests(3, ['title' => 'Sooner trip']);
    tripWithRequests(0, ['title' => 'Quiet trip']);

    $this->actingAs($this->organizer)->get(route('join-requests.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Trips/PendingJoinRequests')
            ->where('pendingJoinRequestCount', 4)
            ->has('groups', 2)
            ->where('groups.0.trip.title', 'Sooner trip')
            ->has('groups.0.requests', 3)
            ->where('groups.0.requests.0.phone', null)
            ->where('groups.1.trip.title', 'Later trip'));

    $this->get(route('dashboard'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('joinRequestTrips', 2)
            ->where('joinRequestTrips.0.count', 3)
            ->has('joinRequestTrips.0.names', 2));
});

test('requests nobody can accept any more are not counted', function (array $attributes) {
    tripWithRequests(2, $attributes);

    $this->actingAs($this->organizer)->get(route('dashboard'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('pendingJoinRequestCount', 0)
            ->has('joinRequestTrips', 0));
})->with([
    'closed trip' => fn () => ['closed_at' => now()],
    'past trip' => fn () => ['start_date' => today()->subDays(5), 'end_date' => today()->subDay()],
]);

test('an organizer sees only requests for their own trips', function () {
    tripWithRequests(2);

    $this->actingAs(User::factory()->create())->get(route('join-requests.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('pendingJoinRequestCount', 0)
            ->has('groups', 0));
});

test('answering a request takes it off the list', function () {
    $trip = tripWithRequests(2);
    [$accepted, $declined] = TripJoinRequest::query()->get()->all();

    $this->actingAs($this->organizer)->from(route('join-requests.index'))
        ->post(route('trips.join-requests.accept', [$trip, $accepted]))
        ->assertRedirect(route('join-requests.index'));
    $this->post(route('trips.join-requests.decline', [$trip, $declined]));

    expect($accepted->fresh()->status)->toBe(TripJoinRequestStatus::Accepted);
    $this->get(route('join-requests.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('pendingJoinRequestCount', 0)->has('groups', 0));
});

test('guests cannot open the join requests page', function () {
    $this->get(route('join-requests.index'))->assertRedirect(route('login'));
});
