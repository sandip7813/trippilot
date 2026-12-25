<?php

use App\Models\ContentPage;
use App\Models\SeoSetting;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

beforeEach(function () {
    skipUnlessMongoDbAvailable();

    Cache::flush();
    config(['app.name' => 'TripPilot']);
    Trip::query()->whereNotNull('_id')->delete();
});

test('text saved for a main page appears on it straight away', function (string $page, string $route, array $query) {
    $superAdmin = User::factory()->superAdmin()->create();
    $this->get(route($route, $query));

    $this->actingAs($superAdmin)
        ->put(route('admin.super.seo.update'), ['page' => $page, 'title' => 'My new title', 'description' => 'My new description'])
        ->assertSessionHasNoErrors();

    $this->get(route($route, $query))
        ->assertSee('<title data-inertia="">My new title - TripPilot</title>', false)
        ->assertSee('name="description" content="My new description"', false);
    expect(SeoSetting::query()->sole())
        ->page->toBe($page)
        ->updated_by->toBe($superAdmin->id);
})->with([
    'home' => ['home', 'home', []],
    'open trips' => ['open_trips', 'open-trips.index', []],
    'past open trips' => ['past_open_trips', 'open-trips.index', ['past' => 1]],
    'pricing' => ['pricing', 'pricing', []],
    'contact' => ['contact', 'contact', []],
]);

test('text saved for a content page changes its tags but not the page itself', function () {
    $page = ContentPage::factory()->create(['title' => 'About us']);

    $this->actingAs(User::factory()->superAdmin()->create())
        ->put(route('admin.super.seo.update'), ['page' => "content_page:{$page->id}", 'title' => 'Meet the team', 'description' => 'Who we are']);

    $this->get(route('pages.show', $page))
        ->assertSee('<title data-inertia="">Meet the team - TripPilot</title>', false)
        ->assertSee('name="description" content="Who we are"', false)
        ->assertInertia(fn ($inertia) => $inertia->where('page.title', 'About us'));
});

test('text saved for one open trip does not affect another', function () {
    $owner = User::factory()->create();
    $trip = Trip::factory()->forUser($owner)->openTrip()->create();
    $otherTrip = Trip::factory()->forUser($owner)->openTrip()->create();

    $this->actingAs(User::factory()->superAdmin()->create())
        ->put(route('admin.super.seo.update'), ['page' => "trip:{$trip->id}", 'title' => 'Best Goa trip', 'description' => '']);

    $this->get(route('open-trips.show', $trip))
        ->assertSee('<title data-inertia="">Best Goa trip - TripPilot</title>', false)
        ->assertSee('name="description" content="Join this ', false);
    $this->get(route('open-trips.show', $otherTrip))->assertDontSee('Best Goa trip');
});

test('clearing both fields brings back the default text', function () {
    SeoSetting::factory()->create(['page' => 'contact']);

    $this->actingAs(User::factory()->superAdmin()->create())
        ->put(route('admin.super.seo.update'), ['page' => 'contact', 'title' => '', 'description' => '']);

    $this->get(route('contact'))->assertSee('<title data-inertia="">Contact us - TripPilot</title>', false);
    $this->assertDatabaseEmpty('seo_settings');
});

test('the screen lists every public page and leaves out private ones', function () {
    $owner = User::factory()->create();
    $openTrip = Trip::factory()->forUser($owner)->openTrip()->create();
    Trip::factory()->forUser($owner)->create();
    Trip::factory()->forUser($owner)->openTrip()->archived()->create();
    $draft = ContentPage::factory()->draft()->create();
    SeoSetting::factory()->create(['page' => "trip:{$openTrip->id}", 'title' => 'Saved title', 'description' => null]);

    $this->actingAs(User::factory()->superAdmin()->create())
        ->get(route('admin.super.seo.show'))
        ->assertInertia(fn ($page) => $page
            ->component('admin/super/Seo')
            ->has('mainPages', 5)
            ->where('contentPages', fn ($pages) => $pages->pluck('path')->contains('/terms')
                && ! $pages->pluck('key')->contains("content_page:{$draft->id}"))
            ->has('trips.data', 1)
            ->where('trips.data.0.key', "trip:{$openTrip->id}")
            ->where('trips.data.0.title', 'Saved title')
            ->where('trips.data.0.description', null));
});

test('open trips can be searched by title or destination', function (string $search) {
    $owner = User::factory()->create();
    Trip::factory()->forUser($owner)->openTrip()->create(['title' => 'Beach week', 'destination' => ['label' => 'Goa, India']]);
    Trip::factory()->forUser($owner)->openTrip()->create(['title' => 'Snow trek', 'destination' => ['label' => 'Manali, India']]);

    $this->actingAs(User::factory()->superAdmin()->create())
        ->get(route('admin.super.seo.show', ['search' => $search]))
        ->assertInertia(fn ($page) => $page
            ->has('trips.data', 1)
            ->where('trips.data.0.label', 'Beach week'));
})->with(['title' => 'beach', 'destination' => 'goa']);

test('invalid text and pages that are not public are rejected', function (array $input, string $error) {
    $this->actingAs(User::factory()->superAdmin()->create())
        ->put(route('admin.super.seo.update'), ['page' => 'home', 'title' => 'Fine', 'description' => '', ...$input])
        ->assertSessionHasErrors($error);

    $this->assertDatabaseEmpty('seo_settings');
})->with([
    'long title' => [['title' => str_repeat('a', 71)], 'title'],
    'long description' => [['description' => str_repeat('a', 201)], 'description'],
    'unknown page' => [['page' => 'dashboard'], 'page'],
    'missing content page' => [['page' => 'content_page:999999'], 'page'],
    'malformed trip' => [['page' => 'trip:nope'], 'page'],
]);

test('a private trip cannot be given search text', function () {
    $trip = Trip::factory()->forUser(User::factory()->create())->create();

    $this->actingAs(User::factory()->superAdmin()->create())
        ->put(route('admin.super.seo.update'), ['page' => "trip:{$trip->id}", 'title' => 'Nope'])
        ->assertSessionHasErrors('page');
});

test('regular admins cannot see or change SEO text', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('admin.super.seo.show'))->assertForbidden();
    $this->actingAs($admin)
        ->put(route('admin.super.seo.update'), ['page' => 'home', 'title' => 'Nope'])
        ->assertForbidden();

    $this->assertDatabaseEmpty('seo_settings');
});
