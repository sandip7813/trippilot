<?php

namespace App\Support\Trips;

use Illuminate\Support\Carbon;

class TripDateRange
{
    /**
     * Shortest readable form: "12–16 Jan 2027", "30 Jan – 2 Feb 2027".
     */
    public static function format(?Carbon $start, ?Carbon $end): ?string
    {
        if ($start === null || $end === null || $start->isSameDay($end)) {
            return ($start ?? $end)?->format('j M Y');
        }

        return match (true) {
            $start->isSameMonth($end) => $start->format('j').'–'.$end->format('j M Y'),
            $start->isSameYear($end) => $start->format('j M').' – '.$end->format('j M Y'),
            default => $start->format('j M Y').' – '.$end->format('j M Y'),
        };
    }
}
