<?php

namespace App\Http\Controllers;

use App\Actions\Trips\GenerateTripItinerary;
use App\Actions\Trips\PublishOpenTrip;
use App\Actions\Trips\SendTripChatMessage;
use App\Actions\Trips\SyncTripCoverImage;
use App\Enums\TravelStyle;
use App\Enums\TripJoinRequestStatus;
use App\Enums\TripPhase;
use App\Enums\TripRouteMode;
use App\Enums\TripScope;
use App\Enums\TripStatus;
use App\Enums\TripType;
use App\Exceptions\AiGenerationException;
use App\Http\Requests\ChatTripRequest;
use App\Http\Requests\StoreTripRequest;
use App\Http\Requests\UpdateTripRequest;
use App\Http\Requests\UploadTripCoverImageRequest;
use App\Models\Trip;
use App\Models\TripInquiry;
use App\Models\TripJoinRequest;
use App\Models\User;
use App\Services\Expenses\ExpenseSheetPresenter;
use App\Services\Hotels\TripHotelsService;
use App\Services\Trains\TripTrainHaltsService;
use App\Services\Trains\TripTrainService;
use App\Services\Transport\TripAirportsService;
use App\Services\Transport\TripPublicTransportService;
use App\Services\Trips\OpenTripPresenter;
use App\Services\Trips\TripAiContextBuilder;
use App\Services\Trips\TripCoverImageService;
use App\Services\Trips\TripPackingList;
use App\Services\Weather\TripWeatherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class TripController extends Controller
{
    public function index(Request $request): Response
    {
        $filter = $request->string('filter', 'all')->toString();

        $query = match ($filter) {
            'shared' => Trip::query()->sharedWithUser($request->user()->id),
            'favorites', 'archived' => Trip::query()->forUser($request->user()->id),
            default => Trip::query()->forUserOrCollaborator($request->user()->id),
        };

        $query = match ($filter) {
            'favorites' => $query->favorites()->active(),
            'archived' => $query->archived(),
            'closed' => $query->closed(),
            default => $query->active(),
        };

        $phaseCounts = collect(TripPhase::cases())
            ->mapWithKeys(fn (TripPhase $case): array => [
                $case->value => (clone $query)->inPhase($case)->count(),
            ])
            ->all();
        $phase = TripPhase::tryFrom($request->string('phase')->toString()) ?? TripPhase::firstWithTrips($phaseCounts);

        // Closed trips are one list, latest closed first, whatever their dates.
        $trips = ($filter === 'closed'
            ? (clone $query)->orderByDesc('closed_at')
            : (clone $query)->inPhase($phase)->orderedForPhase($phase))
            ->paginate(9)
            ->withQueryString()
            ->through(fn (Trip $trip): array => $trip->toFrontend());

        return Inertia::render('Trips/Index', [
            'trips' => $trips,
            'filter' => $filter,
            'phase' => $phase->value,
            'phaseCounts' => $phaseCounts,
            'counts' => $this->tripCounts($request->user()->id),
        ]);
    }

    public function groupTours(Request $request, OpenTripPresenter $presenter): Response
    {
        $user = $request->user();

        $owned = Trip::query()
            ->forUser($user->id)
            ->published()
            ->active()
            ->orderBy('start_date')
            ->orderByDesc('created_at')
            ->paginate(9)
            ->withQueryString()
            ->through(fn (Trip $trip): array => $trip->toFrontend());

        $joinRequests = TripJoinRequest::query()
            ->where('user_id', $user->id)
            ->where('status', '!=', TripJoinRequestStatus::Accepted->value)
            ->orderByDesc('created_at')
            ->get();

        $inquiries = TripInquiry::query()
            ->where('sender_id', $user->id)
            ->orderByDesc('updated_at')
            ->get();

        $joinedTrips = Trip::query()
            ->sharedWithUser($user->id)
            ->get()
            ->filter(fn (Trip $trip): bool => $trip->isMember($user));

        $requestedTrips = Trip::query()
            ->whereIn('id', $joinRequests->pluck('trip_id')->unique()->all())
            ->get()
            ->keyBy(fn (Trip $trip): string => (string) $trip->id);

        $contactedTrips = Trip::query()
            ->whereIn('id', $inquiries->pluck('trip_id')->unique()->all())
            ->get()
            ->keyBy(fn (Trip $trip): string => (string) $trip->id);

        $requested = $joinRequests
            ->map(function (TripJoinRequest $joinRequest) use ($requestedTrips, $presenter): ?array {
                $trip = $requestedTrips->get($joinRequest->trip_id);

                if ($trip === null) {
                    return null;
                }

                return [
                    'trip' => $presenter->overview($trip),
                    'status' => $joinRequest->status->value,
                    'status_label' => $joinRequest->status->label(),
                    'requested_at' => $joinRequest->created_at?->toIso8601String(),
                ];
            })
            ->filter()
            ->values();

        $joined = $joinedTrips
            ->map(fn (Trip $trip): array => $presenter->overview($trip))
            ->values();

        $contacted = $inquiries
            ->map(function (TripInquiry $inquiry) use ($contactedTrips, $presenter): ?array {
                $trip = $contactedTrips->get($inquiry->trip_id);

                if ($trip === null) {
                    return null;
                }

                return [
                    'trip' => $presenter->overview($trip),
                    'subject' => $inquiry->subject,
                    'contacted_at' => $inquiry->created_at?->toIso8601String(),
                ];
            })
            ->filter()
            ->values();

        return Inertia::render('GroupTours/Index', [
            'owned' => $owned,
            'requested' => $requested,
            'joined' => $joined,
            'contacted' => $contacted,
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Trips/Create', [
            'tripTypes' => $this->tripTypeOptions(),
            'tripStatuses' => $this->tripStatusOptions(),
            'travelStyles' => $this->travelStyleOptions(),
            'defaultOrigin' => $request->user()->homeCityLocation(),
        ]);
    }

    public function store(StoreTripRequest $request, SyncTripCoverImage $syncTripCoverImage, PublishOpenTrip $publishOpenTrip): RedirectResponse
    {
        $validated = Arr::except($request->validated(), ['make_open_trip']);
        $makeOpenTrip = $request->boolean('make_open_trip');

        $locations = $this->prepareTripLocations($validated);

        $trip = Trip::query()->create([
            ...$validated,
            ...$locations,
            'type' => $validated['type'] ?? TripType::Vacation->value,
            'user_id' => $request->user()->id,
            'status' => $request->enum('status', TripStatus::class) ?? TripStatus::Draft,
            'is_favorite' => false,
            'itinerary' => [
                'days' => [],
                'summary' => '',
                'packing_list' => [],
                'budget_breakdown' => [],
            ],
        ]);

        $syncTripCoverImage($trip, onlyIfMissing: true);

        if ($makeOpenTrip) {
            return $this->publishAndRedirectToOpenTripSetup($trip, $request->user(), $publishOpenTrip);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Trip created. Your destination cover will appear shortly.'),
        ]);

        return to_route('trips.show', $trip);
    }

    private function publishAndRedirectToOpenTripSetup(Trip $trip, User $owner, PublishOpenTrip $publishOpenTrip): RedirectResponse
    {
        try {
            $publishOpenTrip->publish($trip, $owner);

            Inertia::flash('toast', [
                'type' => 'success',
                'message' => __('Trip created and published. Fill in the group details below so travelers know what to expect.'),
            ]);
        } catch (RuntimeException $exception) {
            Inertia::flash('toast', [
                'type' => 'warning',
                'message' => __('Trip created, but not published yet: :reason Finish the group details below and publish when ready.', ['reason' => $exception->getMessage()]),
            ]);
        }

        return to_route('trips.edit', $trip);
    }

    public function show(
        Trip $trip,
        TripWeatherService $tripWeather,
        TripTrainService $tripTrains,
        TripHotelsService $tripHotels,
        TripAirportsService $tripAirports,
        TripPublicTransportService $tripPublicTransport,
        TripAiContextBuilder $tripAiContext,
    ): Response {
        $this->authorize('view', $trip);

        return Inertia::render('Trips/Show', [
            'trip' => $trip->toFrontend(),
            'packing' => fn (): ?array => $trip->isViewableBy(request()->user()) ? app(TripPackingList::class)->items($trip, request()->user()) : null,
            'aiConfigured' => filled(config('integrations.ai.drivers.gemini.api_key')),
            'ragCoverage' => $tripAiContext->ragCoverage($trip),
            'weather' => Inertia::defer(fn () => $tripWeather->forTrip($trip), 'trip-extras'),
            'trainTimings' => Inertia::defer(fn () => $tripTrains->forTrip($trip), 'trip-extras'),
            'hotels' => Inertia::defer(fn () => $tripHotels->forTrip($trip), 'trip-extras'),
            'airports' => Inertia::defer(fn () => $tripAirports->forTrip($trip), 'airports'),
            'publicTransport' => Inertia::defer(fn () => $tripPublicTransport->forTrip($trip), 'public-transport'),
            'expenses' => Inertia::defer(fn () => app(ExpenseSheetPresenter::class)->forTrip($trip, request()->user()), 'expenses'),
        ]);
    }

    public function hotels(Trip $trip, Request $request, TripHotelsService $tripHotels): JsonResponse
    {
        $this->authorize('view', $trip);

        $validated = $request->validate([
            'location' => ['required', 'integer', 'min:0', 'max:50'],
            'offset' => ['required', 'integer', 'min:0', 'max:1000'],
        ]);

        $page = $tripHotels->pageForLocation($trip, (int) $validated['location'], (int) $validated['offset']);

        abort_if($page === null, 404);

        return response()->json($page);
    }

    public function airportTransfer(Trip $trip, Request $request, TripAirportsService $tripAirports): JsonResponse
    {
        $this->authorize('view', $trip);

        $validated = $request->validate([
            'location' => ['required', 'integer', 'min:0', 'max:50'],
            'airport' => ['nullable', 'string', 'regex:/^[A-Za-z]{3}$/'],
        ]);

        $transfer = $tripAirports->transferForLocation($trip, (int) $validated['location'], $validated['airport'] ?? null);

        abort_if($transfer === null, 404);

        return response()->json($transfer);
    }

    public function publicTransport(Trip $trip, Request $request, TripPublicTransportService $tripPublicTransport): JsonResponse
    {
        $this->authorize('view', $trip);

        $validated = $request->validate([
            'location' => ['required', 'integer', 'min:0', 'max:50'],
        ]);

        $publicTransport = $tripPublicTransport->forLocation($trip, (int) $validated['location']);

        abort_if($publicTransport === null, 404);

        return response()->json($publicTransport);
    }

    public function trainHalts(Trip $trip, string $trainNumber, Request $request, TripTrainHaltsService $tripTrainHalts): JsonResponse
    {
        $this->authorize('view', $trip);

        $validated = $request->validate([
            'from' => ['required', 'string', 'min:2', 'max:6'],
            'to' => ['required', 'string', 'min:2', 'max:6'],
            'date' => ['nullable', 'date'],
            'from_sequence' => ['nullable', 'integer', 'min:1'],
            'to_sequence' => ['nullable', 'integer', 'min:1'],
        ]);

        return response()->json(
            $tripTrainHalts->forSegment($trainNumber, $validated),
        );
    }

    public function trainLiveStatus(Trip $trip, Request $request, TripTrainService $tripTrains): JsonResponse
    {
        $this->authorize('view', $trip);

        $validated = $request->validate([
            'from' => ['required', 'string', 'min:2', 'max:6'],
            'to' => ['required', 'string', 'min:2', 'max:6'],
            'date' => ['nullable', 'date'],
        ]);

        return response()->json(
            $tripTrains->liveStatusForLeg($validated['from'], $validated['to'], $validated['date'] ?? null),
        );
    }

    public function edit(Trip $trip): Response
    {
        $this->authorize('update', $trip);

        return Inertia::render('Trips/Edit', [
            'trip' => $trip->toFrontend(),
            'tripTypes' => $this->tripTypeOptions(),
            'tripStatuses' => $this->tripStatusOptions(),
            'travelStyles' => $this->travelStyleOptions(),
        ]);
    }

    public function update(UpdateTripRequest $request, Trip $trip, SyncTripCoverImage $syncTripCoverImage): RedirectResponse
    {
        $this->authorize('update', $trip);

        $validated = $request->validated();
        $previousDestinationLabel = Trip::normalizeLocation($trip->getAttribute('destination'))['label'] ?? null;

        if (array_key_exists('origin', $validated) || array_key_exists('destination', $validated)) {
            $locations = $this->prepareTripLocations([
                'origin' => $validated['origin'] ?? Trip::normalizeLocation($trip->getAttribute('origin')),
                'destination' => $validated['destination'] ?? Trip::normalizeLocation($trip->getAttribute('destination')),
            ]);

            $validated = [
                ...$validated,
                ...$locations,
            ];
        }

        $itineraryCleared = false;

        if ($trip->hasGeneratedItinerary() && $trip->materialAttributesDiffer($validated)) {
            $validated['itinerary'] = Trip::emptyItinerary();
            $validated['status'] = TripStatus::Draft;
            $itineraryCleared = true;
        }

        $trip->update($validated);

        $newDestinationLabel = Trip::normalizeLocation($trip->getAttribute('destination'))['label'] ?? null;
        $destinationChanged = ($previousDestinationLabel ?? '') !== ($newDestinationLabel ?? '');

        if ($destinationChanged) {
            $trip->update([
                'cover_image_path' => null,
                'cover_image_thumb_path' => null,
                'cover_image_source' => null,
                'cover_image_source_index' => null,
                'cover_image_ref' => null,
                'cover_image_tried_refs' => [],
                'cover_image_exhausted' => false,
                'cover_image_attribution' => null,
            ]);

            $syncTripCoverImage($trip->fresh(), onlyIfMissing: true);
        }

        if ($itineraryCleared) {
            Inertia::flash('toast', [
                'type' => 'warning',
                'message' => __('Trip updated. Your previous AI itinerary was removed — generate a new one when ready.'),
            ]);
        } else {
            Inertia::flash('toast', ['type' => 'success', 'message' => __('Trip updated.')]);
        }

        return to_route('trips.show', $trip);
    }

    public function destroy(Trip $trip): RedirectResponse
    {
        $this->authorize('delete', $trip);

        $trip->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Trip deleted.')]);

        return to_route('trips.index');
    }

    public function toggleFavorite(Trip $trip): RedirectResponse
    {
        $this->authorize('update', $trip);

        $trip->update([
            'is_favorite' => ! $trip->is_favorite,
        ]);

        return back();
    }

    public function syncCover(Trip $trip, SyncTripCoverImage $syncTripCoverImage): RedirectResponse
    {
        $this->authorize('update', $trip);

        $syncTripCoverImage($trip, onlyIfMissing: false);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Looking for another photo from a different source.'),
        ]);

        return back();
    }

    public function uploadCover(
        UploadTripCoverImageRequest $request,
        Trip $trip,
        TripCoverImageService $coverImageService,
    ): RedirectResponse {
        $this->authorize('update', $trip);

        $path = $coverImageService->storeUpload($trip, $request->file('cover'));

        if ($path === null) {
            return back()->withErrors([
                'cover' => __('The cover image could not be uploaded.'),
            ]);
        }

        $trip->increment('cover_image_version');

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Cover image uploaded.'),
        ]);

        return back();
    }

    public function generateItinerary(Trip $trip, Request $request, GenerateTripItinerary $generateItinerary): RedirectResponse
    {
        $this->authorize('generateItinerary', $trip);

        $destination = Trip::normalizeLocation($trip->getAttribute('destination'));

        if ($destination === null || $destination['label'] === null || $destination['label'] === '') {
            return back()->withErrors([
                'destination' => __('Set a destination before generating an itinerary.'),
            ]);
        }

        if (! filled(config('integrations.ai.drivers.gemini.api_key'))) {
            return back()->withErrors([
                'ai' => __('AI itinerary generation is not available right now.'),
            ]);
        }

        try {
            $generateItinerary($trip, $request->user());
        } catch (AiGenerationException $exception) {
            return back()->withErrors([
                'ai' => $exception->getMessage(),
            ]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Itinerary generated!')]);

        return to_route('trips.show', $trip);
    }

    public function chat(ChatTripRequest $request, Trip $trip, SendTripChatMessage $sendTripChatMessage): RedirectResponse
    {
        $this->authorize('chat', $trip);

        if (! filled(config('integrations.ai.drivers.gemini.api_key'))) {
            return back()->withErrors([
                'ai' => __('Trip chat is not available right now.'),
            ]);
        }

        try {
            $result = $sendTripChatMessage($trip, $request->validated('message'), $request->user());
        } catch (AiGenerationException $exception) {
            return back()->withErrors([
                'chat' => $exception->getMessage(),
            ]);
        }

        if ($result['patch_applied']) {
            Inertia::flash('toast', [
                'type' => 'success',
                'message' => __('Trip updated based on your request.'),
            ]);
        }

        return back();
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    protected function tripTypeOptions(): array
    {
        return array_map(
            fn (TripType $type): array => [
                'value' => $type->value,
                'label' => $type->label(),
            ],
            TripType::cases(),
        );
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    protected function tripStatusOptions(): array
    {
        return array_map(
            fn (TripStatus $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
            ],
            TripStatus::cases(),
        );
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    protected function travelStyleOptions(): array
    {
        return array_map(
            fn (TravelStyle $style): array => [
                'value' => $style->value,
                'label' => $style->label(),
            ],
            TravelStyle::cases(),
        );
    }

    /**
     * @param  array{origin?: array<string, mixed>|null, destination?: array<string, mixed>|null, waypoints?: list<array<string, mixed>>|null, route_mode?: string|null, returns_to_origin?: bool|null}  $validated
     * @return array{
     *     origin: array<string, mixed>|null,
     *     destination: array<string, mixed>|null,
     *     waypoints: list<array<string, mixed>>,
     *     route_mode: TripRouteMode,
     *     returns_to_origin: bool,
     *     trip_scope: TripScope|null,
     * }
     */
    protected function prepareTripLocations(array $validated): array
    {
        $origin = Trip::normalizeLocation($validated['origin'] ?? null);
        $waypoints = Trip::normalizeWaypoints($validated['waypoints'] ?? null);
        $routeMode = TripRouteMode::tryFrom((string) ($validated['route_mode'] ?? ''))
            ?? (count($waypoints) >= 2 ? TripRouteMode::MultiCity : TripRouteMode::Simple);

        if ($routeMode === TripRouteMode::MultiCity) {
            $lastWaypoint = $waypoints[array_key_last($waypoints)] ?? null;
            $destination = is_array($lastWaypoint)
                ? ($lastWaypoint['location'] ?? null)
                : Trip::normalizeLocation($validated['destination'] ?? null);
        } else {
            $destination = Trip::normalizeLocation($validated['destination'] ?? null);
            $waypoints = [];
            $routeMode = TripRouteMode::Simple;
        }

        $returnsToOrigin = filter_var(
            $validated['returns_to_origin'] ?? true,
            FILTER_VALIDATE_BOOLEAN,
        );

        $locations = collect([$origin, ...collect($waypoints)->pluck('location')->all(), $destination])
            ->filter(fn (mixed $item): bool => is_array($item))
            ->all();

        return [
            'origin' => $origin,
            'destination' => $destination,
            'waypoints' => $waypoints,
            'route_mode' => $routeMode,
            'returns_to_origin' => $returnsToOrigin,
            'trip_scope' => Trip::resolveTripScopeFromLocations($locations),
        ];
    }

    /**
     * @return array{all: int, favorites: int, closed: int, archived: int, shared: int}
     */
    protected function tripCounts(int $userId): array
    {
        $base = Trip::query()->forUser($userId);

        return [
            'all' => Trip::query()->forUserOrCollaborator($userId)->active()->count(),
            'favorites' => (clone $base)->favorites()->active()->count(),
            'closed' => Trip::query()->forUserOrCollaborator($userId)->closed()->count(),
            'archived' => (clone $base)->archived()->count(),
            'shared' => Trip::query()->sharedWithUser($userId)->active()->count(),
        ];
    }
}
