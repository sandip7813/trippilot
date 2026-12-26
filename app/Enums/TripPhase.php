<?php

namespace App\Enums;

enum TripPhase: string
{
    case Upcoming = 'upcoming';
    case Ongoing = 'ongoing';
    case Past = 'past';

    /**
     * The tab to open when none was asked for: the first one with trips in
     * it, or upcoming when there are none at all.
     *
     * @param  array<string, int>  $counts  number of trips by phase value
     */
    public static function firstWithTrips(array $counts): self
    {
        foreach (self::cases() as $phase) {
            if (($counts[$phase->value] ?? 0) > 0) {
                return $phase;
            }
        }

        return self::Upcoming;
    }

    public function label(): string
    {
        return match ($this) {
            self::Upcoming => 'Upcoming trips',
            self::Ongoing => 'Ongoing trips',
            self::Past => 'Past trips',
        };
    }

    /**
     * The phase of a single trip, e.g. in a status column.
     */
    public function shortLabel(): string
    {
        return match ($this) {
            self::Upcoming => 'Upcoming',
            self::Ongoing => 'Ongoing',
            self::Past => 'Completed',
        };
    }
}
