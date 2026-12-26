<?php

use App\Enums\ExpenseSheetVisibility;
use App\Enums\TripCollaboratorRole;
use App\Models\Trip;
use App\Models\TripJoinRequest;
use App\Models\User;

beforeEach(function () {
    skipUnlessMongoDbAvailable();

    Trip::query()->whereNotNull('_id')->delete();
});

/** @return array<string, mixed> */
function upcomingDates(): array
{
    return ['start_date' => now()->addWeeks(4), 'end_date' => now()->addWeeks(5)];
}

test('closing a trip removes it from active counts and lists, and reopening restores it', function () {
    $owner = User::factory()->create();
    $trip = Trip::factory()->forUser($owner)->road()->create([...upcomingDates(), 'is_favorite' => true]);

    $this->actingAs($owner)->post(route('trips.close', $trip))->assertRedirect();

    $this->get(route('dashboard'))->assertInertia(fn ($page) => $page
        ->where('stats.trips', 0)
        ->where('stats.road_trips', 0)
        ->where('stats.favorites', 0)
        ->where('phaseCounts.upcoming', 0)
        ->where('nextTrip', null)
        ->has('recentTrips', 0)
        ->where('upcomingTripCounts.trips', 0));
    $this->get(route('road-trips.index'))->assertInertia(fn ($page) => $page->has('trips.data', 0));

    $this->post(route('trips.reopen', $trip))->assertRedirect()->assertSessionHasNoErrors();

    $this->get(route('dashboard'))->assertInertia(fn ($page) => $page->where('stats.trips', 1));
});

test('closed trips are listed under the closed filter for everyone on the trip, whatever their dates', function () {
    $owner = User::factory()->create();
    $viewer = User::factory()->create();
    Trip::factory()->forUser($owner)->withCollaborator($viewer)->create([...upcomingDates(), 'closed_at' => now()]);
    Trip::factory()->forUser($owner)->withCollaborator($viewer)->create([
        'start_date' => now()->subWeeks(3), 'end_date' => now()->subWeeks(2), 'closed_at' => now(),
    ]);
    Trip::factory()->forUser($owner)->withCollaborator($viewer)->create(upcomingDates());

    foreach ([$owner, $viewer] as $user) {
        $this->actingAs($user)
            ->get(route('trips.index', ['filter' => 'closed']))
            ->assertInertia(fn ($page) => $page
                ->has('trips.data', 2)
                ->where('trips.data.0.is_closed', true)
                ->where('counts.closed', 2)
                ->where('counts.all', 1));
    }
});

test('only the owner can close or reopen a trip', function (TripCollaboratorRole $role) {
    $collaborator = User::factory()->create();
    $trip = Trip::factory()->forUser(User::factory()->create())->withCollaborator($collaborator, $role)->create();

    $this->actingAs($collaborator)->post(route('trips.close', $trip))->assertForbidden();
    $this->actingAs($collaborator)->post(route('trips.reopen', $trip))->assertForbidden();

    expect($trip->refresh()->isClosed())->toBeFalse();
})->with(TripCollaboratorRole::cases());

test('guests cannot close a trip', function () {
    $trip = Trip::factory()->forUser(User::factory()->create())->create();

    $this->post(route('trips.close', $trip))->assertRedirect(route('login'));
});

test('a closed trip is read-only except for viewing, deleting and expenses', function () {
    $owner = User::factory()->create();
    $editor = User::factory()->create();
    $trip = Trip::factory()->forUser($owner)->withCollaborator($editor, TripCollaboratorRole::Editor)->create([
        'closed_at' => now(),
        'expense_sheet_visibility' => ExpenseSheetVisibility::Shared,
    ]);

    foreach ([$owner, $editor] as $user) {
        foreach (['update', 'generateItinerary', 'chat'] as $ability) {
            expect($user->can($ability, $trip))->toBeFalse();
        }
        foreach (['view', 'manageExpenses', 'createExpenseEntry'] as $ability) {
            expect($user->can($ability, $trip))->toBeTrue();
        }
    }
    expect($owner->can('delete', $trip))->toBeTrue();

    $this->actingAs($owner)->get(route('trips.edit', $trip))->assertForbidden();
    $this->actingAs($owner)->get(route('trips.show', $trip))->assertOk();
    $this->actingAs($owner)->put(route('trips.open-trip.update', $trip), ['category' => 'trek'])->assertForbidden();
});

test('a closed open trip leaves Discover but its page stays without joining', function () {
    $owner = User::factory()->create();
    $visitor = User::factory()->create();
    $trip = Trip::factory()->forUser($owner)->openTrip()->create([...upcomingDates(), 'closed_at' => now()]);

    $this->get(route('open-trips.index'))->assertInertia(fn ($page) => $page->has('trips.data', 0));
    $this->get(route('open-trips.show', $trip))
        ->assertOk()
        ->assertSee('name="robots" content="noindex"', false)
        ->assertInertia(fn ($page) => $page
            ->where('trip.is_closed', true)
            ->where('trip.is_joinable', false));

    $this->actingAs($visitor)
        ->post(route('trips.join-requests.store', $trip), ['travelers_count' => 1, 'phone' => '9876543210'])
        ->assertForbidden();

    expect(TripJoinRequest::query()->where('trip_id', (string) $trip->id)->count())->toBe(0);
});

test('a pending join request cannot be accepted while the trip is closed', function () {
    $owner = User::factory()->create();
    $requester = User::factory()->create();
    $trip = Trip::factory()->forUser($owner)->openTrip()->create([...upcomingDates(), 'closed_at' => now()]);
    $joinRequest = TripJoinRequest::factory()->create(['trip_id' => (string) $trip->id, 'user_id' => $requester->id]);

    $this->actingAs($owner)
        ->post(route('trips.join-requests.accept', [$trip, $joinRequest]))
        ->assertSessionHasErrors(['join' => 'This trip is closed. Reopen it to accept requests.']);

    expect($trip->refresh()->isMember($requester))->toBeFalse();
});

test('a closed trip cannot be published', function () {
    $owner = User::factory()->create();
    $trip = Trip::factory()->forUser($owner)->openTrip()->create([
        ...upcomingDates(), 'visibility' => 'private', 'closed_at' => now(),
    ]);

    $this->actingAs($owner)->post(route('trips.publish', $trip))
        ->assertSessionHasErrors(['visibility' => 'This trip is closed. Reopen it before publishing.']);

    expect($trip->refresh()->isPublic())->toBeFalse();
});

test('closed trips free up the open trip limit, which applies again on reopening', function () {
    config(['trippilot.open_trips.max_active_per_user' => 1]);
    $owner = User::factory()->create();
    $closed = Trip::factory()->forUser($owner)->openTrip()->create([...upcomingDates(), 'closed_at' => now()]);
    $other = Trip::factory()->forUser($owner)->openTrip()->create([...upcomingDates(), 'visibility' => 'private']);

    $this->actingAs($owner)->post(route('trips.publish', $other))->assertSessionHasNoErrors();
    expect($other->refresh()->isPublic())->toBeTrue();

    $this->post(route('trips.reopen', $closed))->assertSessionHasErrors('reopen');
    expect($closed->refresh()->isClosed())->toBeTrue();

    $this->post(route('trips.unpublish', $closed))->assertRedirect();
    $this->post(route('trips.reopen', $closed));
    expect($closed->refresh()->isClosed())->toBeFalse();
});

test('a closed trip cannot be shared', function () {
    $owner = User::factory()->create();
    $trip = Trip::factory()->forUser($owner)->create(['closed_at' => now()]);

    $this->actingAs($owner)->post(route('trips.share-link.store', $trip))->assertForbidden();
    $this->actingAs($owner)
        ->post(route('trips.collaborators.store', $trip), ['email' => 'friend@example.com', 'role' => 'viewer'])
        ->assertForbidden();

    expect($trip->refresh()->share_token)->toBeNull()
        ->and($trip->collaboratorEntries())->toBe([]);
});

test('an existing share link stops working while the trip is closed and works again after reopening', function () {
    $owner = User::factory()->create();
    $trip = Trip::factory()->forUser($owner)->create(['share_token' => str_repeat('a', 40)]);
    $link = route('shared-trips.show', $trip->share_token);

    $this->actingAs($owner)->post(route('trips.close', $trip));
    $this->get($link)->assertNotFound();

    $this->post(route('trips.reopen', $trip));
    $this->get($link)->assertOk();
});
