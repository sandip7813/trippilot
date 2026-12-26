export type TripType = 'vacation' | 'road';

export type TripStatus = 'draft' | 'planned' | 'archived';

export type TravelStyle =
    | 'family'
    | 'business'
    | 'adventure'
    | 'romantic'
    | 'backpacking'
    | 'solo'
    | 'group'
    | 'pilgrimage'
    | 'cruise'
    | 'weekend';

export type TripScope = 'domestic' | 'international';

export type TripRouteMode = 'simple' | 'multi_city';

export type TripLocation = {
    label: string | null;
    lat: number | null;
    lng: number | null;
    place_id?: string | null;
    country_code?: string | null;
};

export type TripWaypoint = {
    sequence: number;
    location: TripLocation | null;
    nights?: number | null;
    notes?: string | null;
};

export type TripRouteStopKind = 'origin' | 'stay' | 'return';

export type TripRouteStop = {
    kind: TripRouteStopKind;
    sequence: number;
    label?: string | null;
    nights?: number | null;
    arrival_date?: string | null;
    departure_date?: string | null;
};

export type TripRouteMapPoint = {
    sequence: number;
    label: string;
    lat: number;
    lng: number;
    kind: TripRouteStopKind;
};

export type TripRouteSummary = {
    route_mode: TripRouteMode;
    returns_to_origin: boolean;
    city_count: number;
    stop_count: number;
    leg_count: number;
    route_points: string[];
    route_display_points?: string[];
    route_label: string;
    route_stops?: TripRouteStop[];
    stay_segments?: Array<{
        sequence: number;
        label?: string | null;
        date_from?: string | null;
        date_to?: string | null;
        nights?: number | null;
    }>;
};

export type TripChatRagSource = {
    document_id: string;
    title: string;
    score?: number | null;
};

export type TripChatMessage = {
    id: string;
    role: 'user' | 'assistant';
    content: string;
    created_at: string;
    patch_applied?: boolean;
    rag_sources?: TripChatRagSource[];
};

export type RagCoverage = {
    has_guides: boolean;
    destination_tags: string[];
    matching_guides: Array<{
        document_id: string;
        title: string;
    }>;
};

export type TripItinerary = {
    days: Array<{
        day: number;
        date?: string | null;
        title?: string;
        city?: string | null;
        waypoint_sequence?: number | null;
        activities?: Array<{
            time?: string | null;
            title: string;
            notes?: string | null;
            city?: string | null;
            kind?: string | null;
        }>;
    }>;
    summary?: string;
    packing_list?: string[];
    budget_breakdown?: Record<string, unknown>;
};

/** The part of an itinerary that guests may see: no budget breakdown. */
/** One line of the logged-in traveler's own packing checklist. */
export type PackingItem = {
    id: string;
    label: string;
    is_packed: boolean;
    is_custom: boolean;
};

export type PublicItinerary = {
    days: Array<{
        day: number;
        date?: string | null;
        title?: string | null;
        activities?: Array<{
            time?: string | null;
            title: string;
            notes?: string | null;
        }>;
    }>;
    summary: string;
    packing_list: string[];
};

export type Trip = {
    id: string;
    user_id: number;
    is_owner: boolean;
    is_member?: boolean;
    can_review?: boolean;
    collaborator_role: TripCollaboratorRole | null;
    collaborators: TripCollaborator[];
    owner: { name: string | null; email: string | null } | null;
    type: TripType;
    type_label: string;
    travel_style: TravelStyle | null;
    travel_style_label: string | null;
    title: string;
    origin: TripLocation | null;
    destination: TripLocation | null;
    route_mode?: TripRouteMode;
    waypoints?: TripWaypoint[];
    returns_to_origin?: boolean;
    route_summary?: TripRouteSummary | null;
    trip_scope: TripScope | null;
    trip_scope_label: string | null;
    start_date: string | null;
    end_date: string | null;
    budget: number | null;
    travelers: number;
    status: TripStatus;
    status_label: string;
    phase: TripPhase;
    phase_label: string;
    is_closed: boolean;
    closed_at: string | null;
    is_favorite: boolean;
    notes: string | null;
    cover_image_url?: string | null;
    cover_image_thumb_url?: string | null;
    cover_image_version?: number;
    cover_image_source?: string | null;
    cover_image_source_label?: string | null;
    cover_image_exhausted?: boolean;
    cover_image_attribution?: {
        source?: string | null;
        author?: string | null;
        license?: string | null;
        credit_url?: string | null;
        description?: string | null;
    } | null;
    itinerary: TripItinerary;
    chat_messages?: TripChatMessage[];
    visibility?: 'private' | 'public' | null;
    published_at?: string | null;
    expense_sheet_visibility?: 'private' | 'shared' | null;
    open_trip?: OpenTripDetails | null;
    /** Only sent to the owner; null while the share link is off. */
    share_url?: string | null;
    created_at: string | null;
    updated_at: string | null;
};

export type OpenTripCostModel = 'cost_sharing' | 'fixed_price' | 'pay_own';

export type OpenTripDetails = {
    category: string | null;
    max_group_size: number | null;
    join_deadline: string | null;
    difficulty: string | null;
    requirements: string | null;
    meeting_point: string | null;
    rules: string | null;
    cost_model: OpenTripCostModel | null;
    cost_amount: number | null;
    cost_currency: string | null;
    cost_inclusions: string | null;
    share_itinerary_with_members: boolean | null;
    member_names_visible: boolean | null;
};

export type TripOption = {
    value: string;
    label: string;
};

export type TripFilter = 'all' | 'favorites' | 'closed' | 'archived' | 'shared';

export type TripPhase = 'upcoming' | 'ongoing' | 'past';

export type TripPhaseCounts = Record<TripPhase, number>;

export type TripCounts = {
    all: number;
    favorites: number;
    closed: number;
    archived: number;
    shared: number;
};

export type TripCollaboratorRole = 'viewer' | 'editor' | 'member';

export type TripCollaboratorStatus = 'pending' | 'accepted';

export type TripCollaborator = {
    user_id: number | null;
    name: string | null;
    email: string;
    role: TripCollaboratorRole;
    role_label: string;
    status: TripCollaboratorStatus;
    added_at: string | null;
};

export function locationLabel(
    location: TripLocation | null | undefined,
): string | null {
    return location?.label ?? null;
}

export function locationHasCoordinates(
    location: TripLocation | null | undefined,
): boolean {
    return location?.lat != null && location?.lng != null;
}

export function openStreetMapUrl(lat: number, lng: number): string {
    return `https://www.openstreetmap.org/?mlat=${lat}&mlon=${lng}#map=12/${lat}/${lng}`;
}

export function openStreetMapBoundsUrl(
    points: Array<{ lat: number; lng: number }>,
): string | null {
    if (points.length === 0) {
        return null;
    }

    if (points.length === 1) {
        return openStreetMapUrl(points[0].lat, points[0].lng);
    }

    const lats = points.map((point) => point.lat);
    const lngs = points.map((point) => point.lng);
    const centerLat = (Math.min(...lats) + Math.max(...lats)) / 2;
    const centerLng = (Math.min(...lngs) + Math.max(...lngs)) / 2;
    const latSpan = Math.max(...lats) - Math.min(...lats);
    const lngSpan = Math.max(...lngs) - Math.min(...lngs);
    const span = Math.max(latSpan, lngSpan);

    let zoom = 6;

    if (span < 0.05) {
        zoom = 12;
    } else if (span < 0.2) {
        zoom = 10;
    } else if (span < 1) {
        zoom = 8;
    } else if (span < 4) {
        zoom = 6;
    } else {
        zoom = 5;
    }

    return `https://www.openstreetmap.org/#map=${zoom}/${centerLat}/${centerLng}`;
}

export function locationRouteLabel(
    origin: TripLocation | null | undefined,
    destination: TripLocation | null | undefined,
): string {
    const from = locationLabel(origin);
    const to = locationLabel(destination);

    if (from && to) {
        return `${from} → ${to}`;
    }

    return to ?? from ?? 'Route not set';
}
