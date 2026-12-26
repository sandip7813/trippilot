<?php

use App\Actions\Trips\TakedownTrip;
use App\Enums\TripCollaboratorRole;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Support\Str;

beforeEach(function () {
    skipUnlessMongoDbAvailable();

    Trip::query()->whereNotNull('_id')->delete();
});

function sharedTrip(User $owner, array $attributes = []): Trip
{
    return Trip::factory()->forUser($owner)->create([
        'share_token' => Str::random(40),
        ...$attributes,
    ]);
}

test('the owner can turn on a share link that guests can open', function () {
    $owner = User::factory()->create();
    $trip = Trip::factory()->forUser($owner)->create();

    $this->actingAs($owner)
        ->post(route('trips.share-link.store', $trip))
        ->assertRedirect();

    $shareUrl = $trip->refresh()->toFrontend($owner)['share_url'];
    auth()->logout();

    $this->get($shareUrl)
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('SharedTrips/Show')
            ->where('trip.title', $trip->title)
            ->where('trip.shared_by', $owner->first_name)
            ->where('trip.open_trip_id', null)
        );
});

test('turning on a link that is already on keeps the same address', function () {
    $owner = User::factory()->create();
    $trip = sharedTrip($owner);
    $token = $trip->share_token;

    $this->actingAs($owner)->post(route('trips.share-link.store', $trip))->assertRedirect();

    expect($trip->refresh()->share_token)->toBe($token);
});

test('a link that was turned off returns 404 and is not reused', function () {
    $owner = User::factory()->create();
    $trip = sharedTrip($owner);
    $oldToken = $trip->share_token;

    $this->actingAs($owner)->delete(route('trips.share-link.destroy', $trip))->assertRedirect();
    $this->get(route('shared-trips.show', $oldToken))->assertNotFound();

    $this->actingAs($owner)->post(route('trips.share-link.store', $trip))->assertRedirect();

    expect($trip->refresh()->share_token)->not->toBeNull()->not->toBe($oldToken);
});

test('guests are sent to log in when changing a share link', function () {
    $trip = Trip::factory()->forUser(User::factory()->create())->create();

    $this->post(route('trips.share-link.store', $trip))->assertRedirect(route('login'));

    expect($trip->refresh()->share_token)->toBeNull();
});

test('collaborators cannot change or see the share link', function (TripCollaboratorRole $role) {
    $collaborator = User::factory()->create();
    $trip = Trip::factory()->forUser(User::factory()->create())
        ->withCollaborator($collaborator, $role)
        ->create(['share_token' => Str::random(40)]);
    $token = $trip->share_token;

    $this->actingAs($collaborator)->post(route('trips.share-link.store', $trip))->assertForbidden();
    $this->actingAs($collaborator)->delete(route('trips.share-link.destroy', $trip))->assertForbidden();

    expect($trip->refresh()->share_token)->toBe($token)
        ->and($trip->toFrontend($collaborator)['share_url'])->toBeNull();
})->with(TripCollaboratorRole::cases());

test('the shared page shows the plan but never private data', function () {
    $owner = User::factory()->create(['email' => 'owner-secret@example.test']);
    $collaborator = User::factory()->create(['email' => 'friend-secret@example.test']);
    $trip = Trip::factory()->forUser($owner)
        ->withCollaborator($collaborator, TripCollaboratorRole::Editor)
        ->create([
            'share_token' => Str::random(40),
            'budget' => 123456,
            'notes' => 'Confidential planning notes',
            'chat_messages' => [['id' => '1', 'role' => 'user', 'content' => 'secret chat']],
            'itinerary' => [
                'days' => [[
                    'day' => 1,
                    'title' => 'Arrival',
                    'internal' => 'hidden day field',
                    'activities' => [['time' => '09:00', 'title' => 'Beach walk', 'cost' => 'hidden cost']],
                ]],
                'summary' => 'A relaxed plan',
                'packing_list' => ['Sunscreen'],
                'budget_breakdown' => ['total' => 987654],
            ],
        ]);

    $response = $this->get(route('shared-trips.show', $trip->share_token))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('trip.itinerary.summary', 'A relaxed plan')
            ->where('trip.itinerary.days.0.activities.0.title', 'Beach walk')
            ->where('trip.itinerary.packing_list', ['Sunscreen'])
        );

    expect(json_encode($response->viewData('page')['props']['trip']))
        ->not->toContain('123456')
        ->not->toContain('987654')
        ->not->toContain('Confidential planning notes')
        ->not->toContain('secret chat')
        ->not->toContain('hidden')
        ->not->toContain($owner->email)
        ->not->toContain($collaborator->email)
        ->not->toContain((string) $trip->id);
});

test('a shared road trip shows its drive and stops without stop notes', function () {
    $trip = Trip::factory()->forUser(User::factory()->create())->road()->create([
        'share_token' => Str::random(40),
        'route' => ['distance_km' => 150, 'duration_seconds' => 10800],
        'stops' => [['label' => 'Lonavala', 'kind' => 'meal', 'notes' => 'Private stop note', 'lat' => 18.7, 'lng' => 73.4]],
    ]);

    $this->get(route('shared-trips.show', $trip->share_token))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('trip.drive.duration_seconds', 10800)
            ->where('trip.stops', [['label' => 'Lonavala', 'kind' => 'meal']])
        );
});

test('a shared open trip points to its public listing', function () {
    $trip = Trip::factory()->forUser(User::factory()->create())->openTrip()
        ->create(['share_token' => Str::random(40)]);

    $this->get(route('shared-trips.show', $trip->share_token))
        ->assertInertia(fn ($page) => $page->where('trip.open_trip_id', (string) $trip->id));
});

test('the shared page has an escaped link preview and stays out of search engines', function () {
    $trip = sharedTrip(User::factory()->create(), [
        'title' => 'Goa <script>alert(1)</script>',
        'destination' => ['label' => 'Goa, India'],
        'start_date' => '2027-01-12',
        'end_date' => '2027-01-16',
        'cover_image_path' => 'trip-covers/x-banner.jpg',
        'cover_image_thumb_path' => 'trip-covers/x-thumb.jpg',
    ]);

    $this->get(route('shared-trips.show', $trip->share_token))
        ->assertSee('property="og:title" content="Goa &lt;script&gt;alert(1)&lt;/script&gt;"', false)
        ->assertSee('property="og:description" content="Trip to Goa, India, 12–16 Jan 2027. See the plan on '.config('app.name').'."', false)
        ->assertSee('property="og:image" content="'.asset('storage/trip-covers/x-thumb.jpg'), false)
        ->assertSee('name="robots" content="noindex"', false)
        ->assertDontSee('<script>alert(1)</script>', false);
});

test('an admin takedown also turns off the share link', function () {
    $trip = Trip::factory()->forUser(User::factory()->create())->openTrip()
        ->create(['share_token' => Str::random(40)]);
    $token = $trip->share_token;

    app(TakedownTrip::class)($trip);

    $this->get(route('shared-trips.show', $token))->assertNotFound();
});
