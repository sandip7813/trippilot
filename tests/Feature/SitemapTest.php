<?php

use App\Models\ContentPage;
use App\Models\Trip;
use App\Models\User;

test('the sitemap lists public pages and published content pages', function () {
    $published = ContentPage::factory()->create(['slug' => 'about-us']);
    $draft = ContentPage::factory()->draft()->create(['slug' => 'secret-draft']);

    $response = $this->get(route('sitemap'));

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', false)
        ->assertSee('<loc>'.route('home').'</loc>', false)
        ->assertSee('<loc>'.route('open-trips.index').'</loc>', false)
        ->assertSee('<loc>'.route('pricing').'</loc>', false)
        ->assertSee('<loc>'.route('terms').'</loc>', false)
        ->assertSee('<loc>'.route('pages.show', $published->slug).'</loc>', false)
        ->assertDontSee($draft->slug);

    expect(simplexml_load_string($response->getContent()))->not->toBeFalse();
});

test('the sitemap lists public trips but not private or archived ones', function () {
    skipUnlessMongoDbAvailable();

    Trip::query()->whereNotNull('_id')->delete();

    $owner = User::factory()->create();
    $openTrip = Trip::factory()->forUser($owner)->openTrip()->create();
    $privateTrip = Trip::factory()->forUser($owner)->create();
    $archivedOpenTrip = Trip::factory()->forUser($owner)->openTrip()->archived()->create();

    $this->get(route('sitemap'))
        ->assertOk()
        ->assertSee('<loc>'.route('open-trips.show', $openTrip).'</loc>', false)
        ->assertDontSee(route('open-trips.show', $privateTrip))
        ->assertDontSee(route('open-trips.show', $archivedOpenTrip));
});
