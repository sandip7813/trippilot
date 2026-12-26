<?php

namespace App\Http\Controllers;

use App\Enums\CountryDialCode;
use App\Enums\SeoPage;
use App\Enums\TripJoinRequestStatus;
use App\Models\Trip;
use App\Models\TripJoinRequest;
use App\Services\Admin\PageSeo;
use App\Services\Trips\OpenTripPageMeta;
use App\Services\Trips\OpenTripPresenter;
use App\Support\PageMeta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public-facing "Discover" listing and read-only overview for open trips.
 * Every response here must be built through OpenTripPresenter's whitelist,
 * never Trip::toFrontend(), since these routes are reachable by guests.
 */
class OpenTripController extends Controller
{
    public function index(Request $request, OpenTripPresenter $presenter, PageSeo $pageSeo): Response
    {
        $showPast = $request->boolean('past');

        $query = Trip::query()->published()->whereNull('closed_at');
        $query = $showPast ? $query->pastTrips() : $query->upcomingOrOngoing();

        if ($category = $request->string('category')->toString()) {
            $query->where('open_trip.category', $category);
        }

        if ($destination = $request->string('destination')->toString()) {
            $query->where('destination.label', 'like', "%{$destination}%");
        }

        $trips = $query
            ->orderBy($showPast ? 'end_date' : 'start_date', $showPast ? 'desc' : 'asc')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Trip $trip): array => $presenter->overview($trip));

        return Inertia::render('OpenTrips/Index', [
            'head' => $this->listingMeta($pageSeo, $showPast, $trips->currentPage(), filled($category) || filled($destination))->toHead(),
            'trips' => $trips,
            'showPast' => $showPast,
            'filters' => $request->only(['category', 'destination']),
        ]);
    }

    /**
     * Autocomplete for the home page search: destinations and trip titles
     * among upcoming published trips that match the typed text.
     */
    public function suggestions(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:80'],
        ]);

        $term = trim($validated['q']);

        $trips = Trip::query()
            ->published()
            ->active()
            ->upcomingOrOngoing()
            ->where(fn ($query) => $query
                ->where('destination.label', 'like', "%{$term}%")
                ->orWhere('title', 'like', "%{$term}%"))
            ->orderBy('start_date')
            ->limit(50)
            ->get();

        $destinations = $trips
            ->map(fn (Trip $trip): ?string => Trip::normalizeLocation($trip->getAttribute('destination'))['label'] ?? null)
            ->filter(fn (?string $label): bool => $label !== null && Str::contains($label, $term, ignoreCase: true))
            ->countBy()
            ->sortDesc()
            ->take(5)
            ->map(fn (int $count, string $label): array => [
                'label' => $label,
                'name' => trim(Str::before($label, ',')),
                'trip_count' => $count,
            ])
            ->values();

        $matchingTrips = $trips
            ->filter(fn (Trip $trip): bool => Str::contains((string) $trip->title, $term, ignoreCase: true))
            ->take(4)
            ->map(fn (Trip $trip): array => [
                'id' => (string) $trip->id,
                'title' => $trip->title,
                'destination' => Trip::normalizeLocation($trip->getAttribute('destination'))['label'] ?? null,
                'start_date' => $trip->start_date?->toDateString(),
            ])
            ->values();

        return response()->json([
            'destinations' => $destinations,
            'trips' => $matchingTrips,
        ]);
    }

    public function show(Request $request, Trip $trip, OpenTripPresenter $presenter, OpenTripPageMeta $pageMeta, PageSeo $pageSeo): Response
    {
        $this->authorize('viewPublic', $trip);

        $user = $request->user();
        $myJoinRequest = null;

        if ($user !== null) {
            $myJoinRequest = TripJoinRequest::query()
                ->where('trip_id', (string) $trip->id)
                ->where('user_id', $user->id)
                ->orderByDesc('created_at')
                ->first();
        }

        $overview = $presenter->overview($trip);

        return Inertia::render('OpenTrips/Show', [
            'head' => $pageSeo->apply(PageSeo::tripKey($trip), $pageMeta->build($trip, $overview))->toHead(),
            'trip' => $overview,
            'isOwner' => $user?->id === $trip->user_id,
            'isMember' => $user !== null && $trip->isMember($user),
            'canReview' => $user !== null && $user->can('review', $trip),
            'countryDialCodes' => CountryDialCode::options(),
            'myJoinRequest' => $myJoinRequest === null ? null : [
                'id' => (string) $myJoinRequest->id,
                'status' => $myJoinRequest->status->value,
                'is_pending' => $myJoinRequest->status === TripJoinRequestStatus::Pending,
            ],
        ]);
    }

    /**
     * Filtered lists point search engines at the unfiltered list; the past
     * list and later pages hold different trips, so they keep their own URL.
     */
    private function listingMeta(PageSeo $pageSeo, bool $showPast, int $page, bool $isFiltered): PageMeta
    {
        $query = $isFiltered ? [] : array_filter([
            'past' => $showPast ? 1 : null,
            'page' => $page > 1 ? $page : null,
        ]);

        $path = route('open-trips.index', $query, absolute: false);

        return $pageSeo->meta($showPast ? SeoPage::PastOpenTrips : SeoPage::OpenTrips, $path);
    }
}
