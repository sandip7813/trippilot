<?php

use App\Enums\TripCollaboratorRole;
use App\Models\Trip;
use App\Models\TripPackingChecklist;
use App\Models\User;
use App\Services\Trips\TripPackingList;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    skipUnlessMongoDbAvailable();

    Trip::query()->whereNotNull('_id')->delete();
    TripPackingChecklist::query()->whereNotNull('_id')->delete();
    Queue::fake();
});

function tripWithPackingList(User $owner, array $labels = ['Passport', 'Jacket']): Trip
{
    return Trip::factory()->forUser($owner)->create([
        'itinerary' => [...Trip::emptyItinerary(), 'packing_list' => $labels],
    ]);
}

/**
 * @return array<string, bool> packed state by label
 */
function packingState(Trip $trip, User $user): array
{
    return array_column(app(TripPackingList::class)->items($trip, $user), 'is_packed', 'label');
}

function packingItemId(string $label): string
{
    return app(TripPackingList::class)->idFor($label);
}

test('a traveler ticks, unticks, adds and removes items', function () {
    $user = User::factory()->create();
    $trip = tripWithPackingList($user);
    $this->actingAs($user);

    $this->patchJson(route('trips.packing.update', [$trip, packingItemId('Passport')]), ['is_packed' => true])->assertOk();
    $this->patchJson(route('trips.packing.update', [$trip, packingItemId('Jacket')]), ['is_packed' => true])->assertOk();
    $this->patchJson(route('trips.packing.update', [$trip, packingItemId('Jacket')]), ['is_packed' => false])->assertOk();
    $this->postJson(route('trips.packing.store', $trip), ['label' => '  Power   bank '])
        ->assertCreated()
        ->assertJsonPath('item.label', 'Power bank');

    expect(packingState($trip, $user))->toBe(['Passport' => true, 'Jacket' => false, 'Power bank' => false]);

    $this->deleteJson(route('trips.packing.destroy', [$trip, packingItemId('Passport')]))->assertOk();
    $this->deleteJson(route('trips.packing.destroy', [$trip, packingItemId('Power bank')]))->assertOk();

    expect(packingState($trip, $user))->toBe(['Jacket' => false]);

    $this->postJson(route('trips.packing.store', $trip), ['label' => 'passport'])->assertCreated()->assertJsonPath('item.label', 'Passport');

    expect(packingState($trip, $user))->toBe(['Passport' => false, 'Jacket' => false])
        ->and(TripPackingChecklist::query()->count())->toBe(1);
});

test('ticks and own items survive a new itinerary', function () {
    $user = User::factory()->create();
    $trip = tripWithPackingList($user);
    $packingList = app(TripPackingList::class);
    $packingList->add($trip, $user, 'Power bank');
    $packingList->setPacked($trip, $user, packingItemId('Passport'), true);

    $trip->update(['itinerary' => [...Trip::emptyItinerary(), 'packing_list' => ['Sunscreen', 'passport']]]);

    expect(packingState($trip, $user))->toBe(['Sunscreen' => false, 'passport' => true, 'Power bank' => false]);
});

test('each person on a trip has their own checklist', function () {
    $owner = User::factory()->create();
    $viewer = User::factory()->create();
    $trip = tripWithPackingList($owner);
    $trip->update(['collaborators' => [['user_id' => $viewer->id, 'email' => $viewer->email, 'role' => TripCollaboratorRole::Viewer->value, 'status' => 'accepted']]]);

    $this->actingAs($viewer)
        ->patchJson(route('trips.packing.update', [$trip, packingItemId('Passport')]), ['is_packed' => true])
        ->assertOk();

    expect(packingState($trip, $viewer)['Passport'])->toBeTrue()
        ->and(packingState($trip, $owner)['Passport'])->toBeFalse();

    $this->actingAs($viewer)->get(route('trips.show', $trip))
        ->assertInertia(fn ($page) => $page->where('packing.0.is_packed', true));
});

test('duplicate, empty and too long items are refused', function (string $label) {
    $user = User::factory()->create();
    $trip = tripWithPackingList($user);

    $this->actingAs($user)
        ->postJson(route('trips.packing.store', $trip), ['label' => $label])
        ->assertJsonValidationErrors('label');

    expect(TripPackingChecklist::query()->count())->toBe(0);
})->with(['JACKET', '   ', str_repeat('a', 121)]);

test('strangers and closed trips cannot change a checklist', function () {
    $owner = User::factory()->create();
    $trip = tripWithPackingList($owner);
    $url = route('trips.packing.update', [$trip, packingItemId('Passport')]);

    $this->actingAs(User::factory()->create())->patchJson($url, ['is_packed' => true])->assertForbidden();
    $this->actingAs($owner)->patchJson(route('trips.packing.update', [$trip, 'unknown']), ['is_packed' => true])->assertNotFound();

    $trip->update(['closed_at' => now()]);
    $this->actingAs($owner)->patchJson($url, ['is_packed' => true])->assertForbidden();
    $this->actingAs($owner)->postJson(route('trips.packing.store', $trip), ['label' => 'Hat'])->assertForbidden();

    expect(TripPackingChecklist::query()->count())->toBe(0);
});

test('admins looking at a trip get no checklist', function () {
    $trip = tripWithPackingList(User::factory()->create());

    $this->actingAs(User::factory()->admin()->create())->get(route('trips.show', $trip))
        ->assertInertia(fn ($page) => $page->where('packing', null));
});

test('copying a trip keeps own items unticked, and deleting it removes the checklist', function () {
    $user = User::factory()->create();
    $trip = tripWithPackingList($user);
    $packingList = app(TripPackingList::class);
    $packingList->add($trip, $user, 'Power bank');
    $packingList->setPacked($trip, $user, packingItemId('Power bank'), true);
    $packingList->remove($trip, $user, packingItemId('Jacket'));

    $this->actingAs($user)->post(route('trips.copy', $trip), [
        'title' => 'Again', 'start_date' => now()->addMonth()->toDateString(), 'travelers' => 1,
    ])->assertRedirect();

    $copy = Trip::query()->where('title', 'Again')->sole();
    expect(packingState($copy, $user))->toBe(['Passport' => false, 'Power bank' => false]);

    $trip->delete();
    expect(TripPackingChecklist::query()->pluck('trip_id')->all())->toBe([(string) $copy->id]);
});
