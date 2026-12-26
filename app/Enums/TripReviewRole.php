<?php

namespace App\Enums;

/**
 * What the reviewed person was on the trip.
 */
enum TripReviewRole: string
{
    case Organizer = 'organizer';
    case Member = 'member';

    public function label(): string
    {
        return match ($this) {
            self::Organizer => 'Organizer',
            self::Member => 'Travel companion',
        };
    }
}
