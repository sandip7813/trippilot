<?php

use App\Models\ContentPage;
use App\Models\Trip;
use App\Models\User;

beforeEach(function () {
    config(['app.name' => 'TripPilot', 'app.url' => 'https://trippilot.test']);
});

test('fixed public pages describe themselves in the first HTML response', function (string $route, string $title, string $canonical) {
    $this->get(route($route))
        ->assertOk()
        ->assertSee('<title data-inertia="">'.$title.' - TripPilot</title>', false)
        ->assertSee('<meta data-inertia="description" name="description" content="', false)
        ->assertSee('rel="canonical" href="'.$canonical.'"', false)
        ->assertSee('images/og-default.jpg', false)
        ->assertDontSee('name="robots"', false);
})->with([
    'home' => ['home', 'Plan, join and share trips', 'https://trippilot.test/'],
    'open trips' => ['open-trips.index', 'Discover open trips', 'https://trippilot.test/open-trips'],
    'pricing' => ['pricing', 'Pricing', 'https://trippilot.test/pricing'],
    'contact' => ['contact', 'Contact us', 'https://trippilot.test/contact'],
]);

test('pages that are not public are kept out of search engines', function () {
    $this->get(route('login'))
        ->assertSee('<title data-inertia="">TripPilot</title>', false)
        ->assertSee('name="robots" content="noindex"', false)
        ->assertDontSee('rel="canonical"', false);
});

test('content pages use the text entered by admins, escaped', function () {
    $page = ContentPage::factory()->create([
        'title' => 'About <script>alert(1)</script>',
        'description' => 'Who "we" are',
    ]);

    $this->get(route('pages.show', $page))
        ->assertSee('<title data-inertia="">About &lt;script&gt;alert(1)&lt;/script&gt; - TripPilot</title>', false)
        ->assertSee('name="description" content="Who &quot;we&quot; are"', false)
        ->assertDontSee('<script>alert(1)</script>', false);
});

test('a draft previewed by an admin is not indexable', function () {
    $draft = ContentPage::factory()->draft()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('pages.show', $draft))
        ->assertSee('name="robots" content="noindex"', false);
});

test('list addresses keep their own canonical unless they are filtered', function (array $query, string $canonical) {
    $this->get(route('open-trips.index', $query))
        ->assertSee('rel="canonical" href="'.$canonical.'"', false);
})->with([
    'filtered' => [['destination' => 'Goa', 'page' => 2], 'https://trippilot.test/open-trips'],
    'past' => [['past' => 1], 'https://trippilot.test/open-trips?past=1'],
    'later page' => [['page' => 2], 'https://trippilot.test/open-trips?page=2'],
]);

describe('open trips', function () {
    beforeEach(function () {
        skipUnlessMongoDbAvailable();

        $this->travelTo('2027-01-01 09:00:00');
    });

    test('a joinable trip advertises its dates, seats and cover', function () {
        $trip = Trip::factory()->forUser(User::factory()->create())->openTrip()->create([
            'title' => 'Beach Getaway',
            'destination' => ['label' => 'Goa, India'],
            'start_date' => '2027-01-12',
            'end_date' => '2027-01-16',
            'cover_image_path' => 'trip-covers/x-banner.jpg',
            'cover_image_thumb_path' => 'trip-covers/x-thumb.jpg',
        ]);

        $this->get(route('open-trips.show', $trip))
            ->assertSee('<title data-inertia="">Beach Getaway: 12–16 Jan 2027 - TripPilot</title>', false)
            ->assertSee('content="Join this 5-day group trip to Goa, India, 12–16 Jan 2027. 8 seats left. View the details and request to join on TripPilot."', false)
            ->assertSee('rel="canonical" href="https://trippilot.test/open-trips/'.$trip->id.'"', false)
            ->assertSee('property="og:image" content="'.asset('storage/trip-covers/x-thumb.jpg'), false)
            ->assertDontSee('name="robots"', false);
    });

    test('a past trip stays indexable but does not invite people to join', function () {
        $trip = Trip::factory()->forUser(User::factory()->create())->openTrip()->create([
            'destination' => ['label' => 'Goa, India'],
            'start_date' => '2026-11-30',
            'end_date' => '2026-12-02',
        ]);

        $this->get(route('open-trips.show', $trip))
            ->assertSee('content="See this 3-day group trip to Goa, India, 30 Nov – 2 Dec 2026. View the trip details on TripPilot."', false)
            ->assertDontSee('name="robots"', false);
    });

    test('a trip without dates or destination leaves those parts out', function () {
        $trip = Trip::factory()->forUser(User::factory()->create())->openTrip()->create([
            'title' => 'Somewhere',
            'destination' => null,
            'start_date' => null,
            'end_date' => null,
        ]);

        $this->get(route('open-trips.show', $trip))
            ->assertSee('<title data-inertia="">Somewhere - TripPilot</title>', false)
            ->assertSee('content="Join this group trip. 8 seats left.', false);
    });

    test('an archived public trip is not indexable', function () {
        $trip = Trip::factory()->forUser(User::factory()->create())->openTrip()->archived()->create();

        $this->get(route('open-trips.show', $trip))
            ->assertSee('name="robots" content="noindex"', false);
    });
});
