<?php

namespace App\Enums;

/**
 * Fixed public pages with their default search title and description, used
 * for any field a super admin has left blank.
 */
enum SeoPage: string
{
    case Home = 'home';
    case OpenTrips = 'open_trips';
    case PastOpenTrips = 'past_open_trips';
    case Pricing = 'pricing';
    case Contact = 'contact';

    public function label(): string
    {
        return match ($this) {
            self::Home => 'Home',
            self::OpenTrips => 'Open trips list',
            self::PastOpenTrips => 'Past open trips list',
            self::Pricing => 'Pricing',
            self::Contact => 'Contact',
        };
    }

    /**
     * The page's public path.
     */
    public function path(): string
    {
        return match ($this) {
            self::Home => route('home', absolute: false),
            self::OpenTrips => route('open-trips.index', absolute: false),
            self::PastOpenTrips => route('open-trips.index', ['past' => 1], absolute: false),
            self::Pricing => route('pricing', absolute: false),
            self::Contact => route('contact', absolute: false),
        };
    }

    public function defaultTitle(): string
    {
        return match ($this) {
            self::Home => 'Plan, join and share trips',
            self::OpenTrips => 'Discover open trips',
            self::PastOpenTrips => 'Past open trips',
            self::Pricing => 'Pricing',
            self::Contact => 'Contact us',
        };
    }

    public function defaultDescription(): string
    {
        return match ($this) {
            self::Home => 'Plan trips with AI, map road trips and join open group trips with fellow travelers. Build your itinerary and split expenses in one place.',
            self::OpenTrips => 'Find open group trips, treks and road trips across India and beyond. Compare dates, costs and seats left, then request to join.',
            self::PastOpenTrips => 'Browse past group trips on TripPilot for destination ideas, routes and itineraries from fellow travelers.',
            self::Pricing => 'Planning trips on TripPilot is free. See what AI features cost in credits and compare one-time credit packs.',
            self::Contact => 'Questions, ideas or trouble with a trip? Get in touch with the TripPilot team.',
        };
    }
}
