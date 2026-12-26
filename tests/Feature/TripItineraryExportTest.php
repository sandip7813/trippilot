<?php

use App\Enums\TripCollaboratorRole;
use App\Models\Trip;
use App\Models\User;
use App\Services\Trips\TripCalendar;
use App\Services\Trips\TripItineraryDocument;

beforeEach(function () {
    skipUnlessMongoDbAvailable();

    Trip::query()->whereNotNull('_id')->delete();
});

function exportableTrip(User $owner, array $attributes = []): Trip
{
    return Trip::factory()->forUser($owner)->create([
        'title' => 'Hills, tea; & rain',
        'destination' => ['label' => 'Aizawl, India', 'lat' => 23.7, 'lng' => 92.7],
        'start_date' => '2027-02-27',
        'end_date' => '2027-03-01',
        'budget' => 98765,
        'notes' => 'Booking code ABC123',
        'itinerary' => [
            'days' => [
                ['day' => 1, 'date' => '2027-02-28', 'title' => 'Arrive', 'city' => 'Aizawl', 'activities' => [
                    ['time' => '08:00 AM', 'title' => 'Fly in', 'notes' => "Bring ID\r\nEND:VCALENDAR"],
                ]],
                ['day' => 3, 'title' => 'Leave', 'activities' => []],
            ],
            'summary' => 'Hills.',
            'packing_list' => ['Jacket'],
            'budget_breakdown' => ['estimated_total' => 98765],
        ],
        ...$attributes,
    ]);
}

/**
 * The calendar with its folded lines joined again.
 */
function unfoldedCalendar(Trip $trip, User $user): string
{
    return str_replace("\r\n ", '', app(TripCalendar::class)->build($trip, $user));
}

test('people on the trip download the pdf and calendar file', function () {
    $owner = User::factory()->create();
    $trip = exportableTrip($owner, ['closed_at' => now()]);

    $pdf = $this->actingAs($owner)->get(route('trips.itinerary.pdf', $trip))->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('Content-Disposition', 'attachment; filename="hills-tea-rain-itinerary.pdf"');
    expect($pdf->getContent())->toStartWith('%PDF');

    $this->get(route('trips.itinerary.calendar', $trip))->assertOk()
        ->assertHeader('Content-Type', 'text/calendar; charset=UTF-8')
        ->assertHeader('Content-Disposition', 'attachment; filename="hills-tea-rain-itinerary.ics"');
});

test('strangers and guests cannot download a trip', function (string $routeName) {
    $trip = exportableTrip(User::factory()->create());

    $this->get(route($routeName, $trip))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get(route($routeName, $trip))->assertForbidden();
})->with(['trips.itinerary.pdf', 'trips.itinerary.calendar']);

test('the pdf shows the plan but not the budget or notes', function () {
    $owner = User::factory()->create();
    $document = app(TripItineraryDocument::class)->build(exportableTrip($owner), $owner);
    $html = view('pdf.trip-itinerary', ['document' => $document])->render();

    expect($html)
        ->toContain('Hills, tea; &amp; rain', 'Sat, 27 Feb 2027 - Mon, 01 Mar 2027', 'Sun, 28 Feb 2027', 'Fly in', 'Jacket')
        ->not->toContain('98765')
        ->not->toContain('98,765')
        ->not->toContain('ABC123');
});

test('the calendar has one all-day entry per planned day', function () {
    $owner = User::factory()->create();
    $trip = exportableTrip($owner);
    $calendar = unfoldedCalendar($trip, $owner);

    expect(substr_count($calendar, 'BEGIN:VEVENT'))->toBe(2)
        ->and(substr_count($calendar, "\r\nEND:VCALENDAR"))->toBe(1)
        ->and($calendar)
        ->toContain("SUMMARY:Hills\\, tea\\; & rain: Day 1 - Arrive\r\nLOCATION:Aizawl\r\n")
        ->toContain("DTSTART;VALUE=DATE:20270228\r\nDTEND;VALUE=DATE:20270301\r\n")
        ->toContain("DTSTART;VALUE=DATE:20270301\r\nDTEND;VALUE=DATE:20270302\r\n")
        ->toContain('DESCRIPTION:08:00 AM Fly in\\n  Bring ID\\nEND:VCALENDAR\\n\\n')
        ->toContain("UID:trip-{$trip->id}-day-1@");
});

test('calendar lines stay within 75 bytes without splitting characters', function () {
    $owner = User::factory()->create();
    $trip = exportableTrip($owner, ['title' => str_repeat('पहाड़ ', 30)]);
    $calendar = app(TripCalendar::class)->build($trip, $owner);

    foreach (explode("\r\n", $calendar) as $line) {
        expect(strlen($line))->toBeLessThanOrEqual(75)->and(mb_check_encoding($line, 'UTF-8'))->toBeTrue();
    }

    expect(unfoldedCalendar($trip, $owner))->toContain(trim(str_repeat('पहाड़ ', 30)));
});

test('a trip without a plan is one calendar entry over all its days', function () {
    $owner = User::factory()->create();
    $trip = exportableTrip($owner, ['itinerary' => Trip::emptyItinerary()]);

    expect(unfoldedCalendar($trip, $owner))
        ->toContain("DTSTART;VALUE=DATE:20270227\r\nDTEND;VALUE=DATE:20270302\r\n")
        ->and(substr_count(unfoldedCalendar($trip, $owner), 'BEGIN:VEVENT'))->toBe(1);
});

test('members get no plan or packing suggestions when the owner hides it', function () {
    $member = User::factory()->create();
    $trip = exportableTrip(User::factory()->create(), [
        'open_trip' => ['share_itinerary_with_members' => false],
        'collaborators' => [['user_id' => $member->id, 'email' => $member->email, 'role' => TripCollaboratorRole::Member->value, 'status' => 'accepted']],
    ]);
    $document = app(TripItineraryDocument::class)->build($trip, $member);

    expect($document['days'])->toBe([])
        ->and($document['summary'])->toBe('')
        ->and($document['packing_list'])->toBe([])
        ->and(unfoldedCalendar($trip, $member))->not->toContain('Fly in');
});
