<?php

namespace App\Http\Controllers;

use App\Models\Trip;
use App\Services\Trips\TripCalendar;
use App\Services\Trips\TripItineraryDocument;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Downloads of a trip for use outside the app. Open to everyone who can view
 * the trip, closed trips included.
 */
class TripItineraryExportController extends Controller
{
    public function pdf(Request $request, Trip $trip, TripItineraryDocument $document): Response
    {
        $this->authorize('view', $trip);

        return $this->download($document->pdf($trip, $request->user()), 'application/pdf', $document->filename($trip, 'pdf'));
    }

    public function calendar(Request $request, Trip $trip, TripCalendar $calendar, TripItineraryDocument $document): Response
    {
        $this->authorize('view', $trip);

        return $this->download($calendar->build($trip, $request->user()), 'text/calendar; charset=UTF-8', $document->filename($trip, 'ics'));
    }

    private function download(string $content, string $contentType, string $filename): Response
    {
        return response($content, 200, [
            'Content-Type' => $contentType,
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
