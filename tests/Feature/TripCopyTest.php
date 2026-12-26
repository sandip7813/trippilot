<?php

use App\Enums\TripCollaboratorRole;
use App\Enums\TripStatus;
use App\Jobs\SyncTripCoverImageJob;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

beforeEach(function () {
    skipUnlessMongoDbAvailable();

    Trip::query()->whereNotNull('_id')->delete();
    Queue::fake();
    $this->travelTo('2027-01-01 10:00:00');
});

/**
 * A three-day trip with every kind of private data filled in.
 */
function copyableTrip(User $owner, array $attributes = []): Trip
{
    return Trip::factory()->forUser($owner)->openTrip()
        ->withCollaborator(User::factory()->create(), TripCollaboratorRole::Editor)
        ->create([
            'title' => 'Mizoram loop',
            'start_date' => '2027-02-27',
            'end_date' => '2027-03-01',
            'budget' => 40000,
            'notes' => 'Booking code ABC123',
            'travelers' => 4,
            'is_favorite' => true,
            'share_token' => Str::random(40),
            'chat_messages' => [['id' => '1', 'role' => 'user', 'content' => 'hello', 'created_at' => '2027-01-01']],
            'waypoints' => [
                ['sequence' => 1, 'location' => ['label' => 'Aizawl', 'lat' => 23.7, 'lng' => 92.7], 'nights' => 1, 'notes' => 'Ask for uncle'],
                ['sequence' => 2, 'location' => ['label' => 'Champhai', 'lat' => 23.4, 'lng' => 93.3], 'nights' => 1, 'notes' => null],
            ],
            'itinerary' => [
                'days' => [
                    ['day' => 1, 'date' => '2027-02-27', 'title' => 'Arrive', 'city' => 'Aizawl', 'activities' => [['time' => '09:00', 'title' => 'Fly in', 'notes' => null, 'kind' => 'transport']]],
                    ['day' => 3, 'date' => '2027-03-01', 'title' => 'Leave', 'activities' => []],
                    ['day' => 3, 'date' => null, 'title' => 'No date', 'activities' => []],
                ],
                'summary' => 'Hills.',
                'packing_list' => ['Jacket'],
                'budget_breakdown' => ['currency' => 'INR', 'estimated_total' => 39000],
            ],
            ...$attributes,
        ]);
}

function copyDetails(array $overrides = []): array
{
    return ['title' => 'My Mizoram', 'start_date' => '2027-04-10', 'travelers' => 2, ...$overrides];
}

function copyOwnedBy(User $user): Trip
{
    return Trip::query()->forUser($user->id)->where('title', 'My Mizoram')->sole();
}

test('an owner copies a trip to new dates without its people, links or chat', function () {
    $owner = User::factory()->create();
    $trip = copyableTrip($owner, ['closed_at' => now()]);

    $response = $this->actingAs($owner)->post(route('trips.copy', $trip), copyDetails());

    $copy = copyOwnedBy($owner);
    $response->assertRedirect(route('trips.show', $copy));

    expect($copy)
        ->start_date->toDateString()->toBe('2027-04-10')
        ->end_date->toDateString()->toBe('2027-04-12')
        ->travelers->toBe(2)
        ->budget->toBe(40000.0)
        ->notes->toBe('Booking code ABC123')
        ->status->toBe(TripStatus::Planned)
        ->is_favorite->toBeFalse()
        ->and($copy->itinerary['days'][0]['activities'][0]['title'])->toBe('Fly in')
        ->and(array_column($copy->itinerary['days'], 'date'))->toBe(['2027-04-10', '2027-04-12', '2027-04-12'])
        ->and($copy->itinerary['budget_breakdown']['estimated_total'])->toBe(39000)
        ->and($copy->waypoints[0]['notes'])->toBe('Ask for uncle')
        ->and($copy->isPublic())->toBeFalse()
        ->and($copy->isClosed())->toBeFalse()
        ->and($copy->collaborators)->toBeNull()
        ->and($copy->share_token)->toBeNull()
        ->and($copy->chat_messages)->toBeNull()
        ->and($copy->open_trip)->toBeNull()
        ->and($trip->refresh()->start_date->toDateString())->toBe('2027-02-27');

    Queue::assertPushed(SyncTripCoverImageJob::class, fn ($job): bool => $job->tripId === (string) $copy->id);
});

test('copying from a share link leaves out private details', function () {
    $user = User::factory()->create();
    $trip = copyableTrip(User::factory()->create(), ['visibility' => null]);

    $this->actingAs($user)
        ->post(route('shared-trips.copy.store', $trip->share_token), copyDetails())
        ->assertRedirect();

    $copy = copyOwnedBy($user);

    expect($copy)
        ->budget->toBeNull()
        ->notes->toBeNull()
        ->and($copy->itinerary['summary'])->toBe('Hills.')
        ->and($copy->itinerary['budget_breakdown'])->toBe([])
        ->and($copy->waypoints[0]['location']['label'])->toBe('Aizawl')
        ->and($copy->waypoints[0]['notes'])->toBeNull();
});

test('a copied open trip has the plan only when the organizer shows it', function (bool $isShown) {
    $user = User::factory()->create();
    $trip = copyableTrip(User::factory()->create());
    $trip->update(['open_trip' => [...$trip->open_trip, 'share_itinerary_with_members' => $isShown]]);

    $this->actingAs($user)->post(route('trips.copy', $trip), copyDetails())->assertRedirect();

    $copy = copyOwnedBy($user);

    expect($copy->hasGeneratedItinerary())->toBe($isShown)
        ->and($copy->status)->toBe($isShown ? TripStatus::Planned : TripStatus::Draft)
        ->and($copy->notes)->toBeNull();
})->with([true, false]);

test('trips a user cannot see cannot be copied', function () {
    $user = User::factory()->create();
    $trip = copyableTrip(User::factory()->create(), ['visibility' => null]);

    $this->actingAs($user)->post(route('trips.copy', $trip), copyDetails())->assertForbidden();

    $trip->update(['closed_at' => now()]);
    $this->actingAs($user)
        ->post(route('shared-trips.copy.store', $trip->share_token), copyDetails())
        ->assertNotFound();

    expect(Trip::query()->forUser($user->id)->count())->toBe(0);
});

test('a copy needs a name, a start date from today and at least one traveler', function () {
    $owner = User::factory()->create();
    $trip = copyableTrip($owner);

    $this->actingAs($owner)
        ->post(route('trips.copy', $trip), copyDetails(['title' => '', 'start_date' => '2026-12-31', 'travelers' => 0]))
        ->assertSessionHasErrors(['title', 'start_date', 'travelers']);

    expect(Trip::query()->count())->toBe(1);
});

test('a road trip copied from a share link keeps its stops and route but not private notes', function () {
    $user = User::factory()->create();
    $route = ['distance_km' => 150.0, 'duration_seconds' => 9000, 'polyline' => [[19.0, 72.8], [18.5, 73.8]]];
    $trip = Trip::factory()->road()->forUser(User::factory()->create())->create([
        'share_token' => Str::random(40),
        'route' => $route,
        'road_profile' => ['vehicle_class' => 'car', 'fuel_type' => 'petrol', 'food_preference' => 'vegetarian'],
        'stops' => [['label' => 'Lonavala', 'lat' => 18.7, 'lng' => 73.4, 'kind' => 'break', 'notes' => 'Meet Ravi']],
    ]);

    $response = $this->actingAs($user)->post(route('shared-trips.copy.store', $trip->share_token), copyDetails());

    $copy = copyOwnedBy($user);
    $response->assertRedirect(route('road-trips.show', $copy));

    expect($copy->routeData()['distance_km'])->toBe(150.0)
        ->and($copy->stops[0]['label'])->toBe('Lonavala')
        ->and($copy->stops[0]['notes'])->toBe('')
        ->and($copy->road_profile)->toBe(['vehicle_class' => 'car', 'fuel_type' => 'petrol']);
});

test('a guest returns to the shared trip after logging in', function () {
    $user = User::factory()->create();
    $trip = copyableTrip(User::factory()->create());
    $copyUrl = route('shared-trips.copy', $trip->share_token);

    $this->post(route('shared-trips.copy.store', $trip->share_token), copyDetails())->assertRedirect(route('login'));
    $this->get($copyUrl)->assertRedirect(route('login'));
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])->assertRedirect($copyUrl);
    $this->get($copyUrl)->assertRedirect(route('shared-trips.show', ['token' => $trip->share_token, 'copy' => 1]));
});

test('a new user returns to the open trip after signing up and choosing a password', function () {
    Mail::fake();
    $trip = copyableTrip(User::factory()->create());
    $copyUrl = route('open-trips.copy', $trip);

    $this->get($copyUrl)->assertRedirect(route('login'));
    $this->post(route('register.store'), [
        'first_name' => 'New',
        'last_name' => 'Person',
        'email' => 'new@example.com',
        'mobile_country_code' => '+91',
        'mobile_number' => '',
    ])->assertRedirect(route('login'));

    User::query()->where('email', 'new@example.com')->sole()->forceFill(['password' => 'one-time-pass'])->save();

    $this->post(route('login.store'), ['email' => 'new@example.com', 'password' => 'one-time-pass'])->assertRedirect($copyUrl);
    $this->get($copyUrl)->assertRedirect(route('password.change'));
    $this->put(route('password.change.update'), [
        'password' => 'new-secure-password',
        'password_confirmation' => 'new-secure-password',
    ])->assertRedirect($copyUrl);
    $this->get($copyUrl)->assertRedirect(route('open-trips.show', ['trip' => $trip, 'copy' => 1]));
});
