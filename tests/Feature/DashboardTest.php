<?php

use App\Enums\TripCollaboratorRole;
use App\Models\Trip;
use App\Models\User;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    skipUnlessMongoDbAvailable();
    Trip::query()->whereNotNull('_id')->delete();

    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('dashboard shows trips invited by other users', function () {
    skipUnlessMongoDbAvailable();
    Trip::query()->whereNotNull('_id')->delete();

    $owner = User::factory()->create();
    $viewer = User::factory()->create();

    Trip::factory()->forUser($owner)->withCollaborator($viewer)->create(['title' => 'Invited Trip']);

    $this->actingAs($viewer)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('stats.invited', 1)
            ->has('invitedTrips', 1)
            ->where('invitedTrips.0.title', 'Invited Trip'));
});

test('dashboard highlights the next departure and phase counts', function () {
    skipUnlessMongoDbAvailable();
    Trip::query()->whereNotNull('_id')->delete();

    $user = User::factory()->create();

    Trip::factory()->forUser($user)->create([
        'title' => 'Later Trip',
        'start_date' => now()->addDays(30)->toDateString(),
        'end_date' => now()->addDays(35)->toDateString(),
    ]);
    Trip::factory()->forUser($user)->create([
        'title' => 'Sooner Trip',
        'start_date' => now()->addDays(5)->toDateString(),
        'end_date' => now()->addDays(8)->toDateString(),
    ]);
    Trip::factory()->forUser($user)->create([
        'title' => 'Past Trip',
        'start_date' => now()->subDays(20)->toDateString(),
        'end_date' => now()->subDays(15)->toDateString(),
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->where('nextTrip.title', 'Sooner Trip')
            ->where('stats.upcoming', now()->addDays(5)->toDateString())
            ->where('phaseCounts.upcoming', 2)
            ->where('phaseCounts.ongoing', 0)
            ->where('phaseCounts.past', 1)
            ->has('recentTrips', 3));
});

test('dashboard prefers a trip that is already under way', function () {
    skipUnlessMongoDbAvailable();
    Trip::query()->whereNotNull('_id')->delete();

    $user = User::factory()->create();

    Trip::factory()->forUser($user)->create([
        'title' => 'Upcoming Trip',
        'start_date' => now()->addDays(2)->toDateString(),
        'end_date' => now()->addDays(4)->toDateString(),
    ]);
    Trip::factory()->forUser($user)->create([
        'title' => 'Current Trip',
        'start_date' => now()->subDay()->toDateString(),
        'end_date' => now()->addDays(3)->toDateString(),
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('nextTrip.title', 'Current Trip')
            ->where('phaseCounts.ongoing', 1));
});

test('dashboard has no next departure when nothing is scheduled', function () {
    skipUnlessMongoDbAvailable();
    Trip::query()->whereNotNull('_id')->delete();

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('nextTrip', null)
            ->where('stats.trips', 0));
});

test('recent trips show whether each trip is upcoming, ongoing or completed', function () {
    skipUnlessMongoDbAvailable();

    $user = User::factory()->create();
    Trip::factory()->forUser($user)->create([
        'title' => 'Finished',
        'start_date' => now()->subDays(10)->toDateString(),
        'end_date' => now()->subDays(5)->toDateString(),
    ]);
    Trip::factory()->forUser($user)->create([
        'title' => 'Under way',
        'start_date' => now()->subDay()->toDateString(),
        'end_date' => now()->addDay()->toDateString(),
    ]);
    Trip::factory()->forUser($user)->create([
        'title' => 'Undated',
        'start_date' => null,
        'end_date' => null,
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page
            ->where('recentTrips', fn ($trips) => collect($trips)->mapWithKeys(fn (array $trip) => [$trip['title'] => $trip['phase_label']])->sortKeys()->all() === [
                'Finished' => 'Completed',
                'Undated' => 'Upcoming',
                'Under way' => 'Ongoing',
            ]));
});

test('the sidebar counts only upcoming trips behind each link', function () {
    skipUnlessMongoDbAvailable();
    Trip::query()->whereNotNull('_id')->delete();

    $user = User::factory()->create();
    $other = User::factory()->create();
    $upcoming = ['start_date' => now()->addWeek(), 'end_date' => now()->addWeeks(2)];
    $past = ['start_date' => now()->subWeeks(2), 'end_date' => now()->subWeek()];

    Trip::factory()->forUser($user)->create($upcoming);
    Trip::factory()->forUser($user)->road()->create($upcoming);
    Trip::factory()->forUser($user)->openTrip()->create($upcoming);
    Trip::factory()->forUser($other)->openTrip()->withCollaborator($user, TripCollaboratorRole::Member)->create($upcoming);
    Trip::factory()->forUser($other)->openTrip()->withCollaborator($user, TripCollaboratorRole::Viewer)->create($upcoming);

    Trip::factory()->forUser($user)->road()->create($past);
    Trip::factory()->forUser($user)->openTrip()->create($past);
    Trip::factory()->forUser($user)->archived()->create($upcoming);
    Trip::factory()->forUser($other)->openTrip()->create($upcoming);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page
            ->where('upcomingTripCounts', ['trips' => 5, 'road_trips' => 1, 'group_tours' => 2]));
});

test('guests get no upcoming trip counts', function () {
    $this->get(route('contact'))
        ->assertInertia(fn ($page) => $page->where('upcomingTripCounts', null));
});
