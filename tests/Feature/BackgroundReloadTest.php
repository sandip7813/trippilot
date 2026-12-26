<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Trip;
use App\Models\User;

beforeEach(function () {
    skipUnlessMongoDbAvailable();

    $this->owner = User::factory()->create();
    $this->trip = Trip::factory()->forUser($this->owner)->create();
    $this->actingAs($this->owner);
});

test('a background reload leaves a validation error for the page that saved', function () {
    $partialReload = fn (string $prop): array => [
        'X-Inertia' => 'true',
        'X-Inertia-Version' => app(HandleInertiaRequests::class)->version(request()),
        'X-Inertia-Partial-Component' => 'Trips/Show',
        'X-Inertia-Partial-Data' => $prop,
    ];

    $this->post(route('trips.expenses.sheet.store', $this->trip), ['participants' => []])
        ->assertSessionHasErrors('participants');

    $this->withCookie(config('session.cookie'), session()->getId());

    $this->get(route('trips.show', $this->trip), [...$partialReload('trip'), 'X-Background-Reload' => 'true'])
        ->assertOk()
        ->assertJsonMissingPath('props.errors.participants');

    $this->flushHeaders()->get(route('trips.show', $this->trip), $partialReload('expenses'))
        ->assertOk()
        ->assertJsonPath('props.errors.participants', fn (?string $message): bool => filled($message));
});

test('a background reload still saves a session it started', function () {
    $this->get(route('dashboard'), ['X-Background-Reload' => 'true'])->assertOk();

    expect(session()->getHandler()->read(session()->getId()))->not->toBeEmpty();
});
