<script setup lang="ts">
import { Form, Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ArrowRight,
    Bike,
    Car,
    Check,
    Clock,
    Coins,
    Copy,
    EyeOff,
    Globe,
    Map as MapIcon,
    MapPin,
    Maximize2,
    Minimize2,
    Navigation,
    Pencil,
    RefreshCw,
    Route,
    Sparkles,
    Trash2,
    UserPlus,
    UsersRound,
    X,
    Zap,
} from '@lucide/vue';
import {
    computed,
    defineAsyncComponent,
    onMounted,
    onUnmounted,
    ref,
} from 'vue';
import RoadTripController from '@/actions/App/Http/Controllers/RoadTripController';
import FormSavingOverlay from '@/components/FormSavingOverlay.vue';
import InputError from '@/components/InputError.vue';
import TripChatPanel from '@/components/trip-hub/TripChatPanel.vue';
import TripHubExpenses from '@/components/trip-hub/TripHubExpenses.vue';
import TripHubHotels from '@/components/trip-hub/TripHubHotels.vue';
import TripHubPackingList from '@/components/trip-hub/TripHubPackingList.vue';
import TripHubPanelHeader from '@/components/trip-hub/TripHubPanelHeader.vue';
import TripHubTabs from '@/components/trip-hub/TripHubTabs.vue';
import type { TripHubTab } from '@/components/trip-hub/TripHubTabs.vue';
import TripBadge from '@/components/TripBadge.vue';
import TripCloseButton from '@/components/TripCloseButton.vue';
import TripClosedNotice from '@/components/TripClosedNotice.vue';
import TripCopyButton from '@/components/TripCopyButton.vue';
import TripCoverPlaceholder from '@/components/TripCoverPlaceholder.vue';
import TripCoverRegenerateButton from '@/components/TripCoverRegenerateButton.vue';
import TripCoverUploadButton from '@/components/TripCoverUploadButton.vue';
import TripDownloadMenu from '@/components/TripDownloadMenu.vue';
import TripReopenButton from '@/components/TripReopenButton.vue';
import TripReviewPrompt from '@/components/TripReviewPrompt.vue';
import TripShareLinkPanel from '@/components/TripShareLinkPanel.vue';
import TripWeatherCard from '@/components/TripWeatherCard.vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useBuyCreditsPrompt } from '@/composables/useBuyCreditsPrompt';
import { useCredits } from '@/composables/useCredits';
import { usePackingItems } from '@/composables/usePackingItems';
import { useTripCoverAutoRefresh } from '@/composables/useTripCoverAutoRefresh';
import { useTripRouteStops } from '@/composables/useTripRouteStops';
import { tripActionColors } from '@/lib/tripActionColors';
import { cn } from '@/lib/utils';
import { edit, index as roadTripsIndex } from '@/routes/road-trips';
import { copy as copyTrip, leave as leaveTrip } from '@/routes/trips';
import { index as inquiriesIndex } from '@/routes/trips/inquiries';
import { index as joinRequestsIndex } from '@/routes/trips/join-requests';
import type { TripExpenses } from '@/types/expenses';
import type { TripHotels } from '@/types/hotel';
import {
    amenityLayerLabels,
    amenityLayerStyle,
    amenityPlaceKey,
    amenityRouteZoneLabel,
    breakDisplayReason,
    breakKindLabel,
    formatDrivingDistance,
    formatDrivingDuration,
    hasCalculatedRoute,
    stopDisplayAddress,
} from '@/types/roadTrip';
import type {
    RoadTrip,
    RoadTripFormOptions,
    RoadTripPlace,
} from '@/types/roadTrip';
import type {
    RagCoverage,
    PackingItem,
    TripCollaborator,
    TripOption,
} from '@/types/trip';
import { locationLabel } from '@/types/trip';
import type { TripWeather } from '@/types/weather';

const RoadTripMap = defineAsyncComponent({
    loader: () => import('@/components/road-trips/RoadTripMap.vue'),
    ssr: false,
});

const props = defineProps<
    RoadTripFormOptions & {
        trip: RoadTrip;
        mapsConfigured: boolean;
        aiConfigured: boolean;
        ragCoverage: RagCoverage;
        amenityLayers: string[];
        weather?: TripWeather | null;
        hotels?: TripHotels | null;
        expenses?: TripExpenses | null;
        /** Null for admins looking at someone else's trip. */
        packing: PackingItem[] | null;
    }
>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Road Trips', href: roadTripsIndex() }],
    },
});

type PanelTab = 'tools' | 'amenities' | 'breaks' | 'stops';

const page = usePage();
const { costLabel } = useCredits();
const { guardSubmit } = useBuyCreditsPrompt();
const breakSuggestionCostLabel = computed(() =>
    costLabel('road_break_suggestions'),
);
const activeAmenityLayer = ref<string | null>(null);
const focusedAmenityPlaceKey = ref<string | null>(null);
const copiedAmenityPlaceKey = ref<string | null>(null);
const activeTab = ref('route');

const packingChecklist = usePackingItems(props.trip.id, () => props.packing);

const detailTabs = computed<TripHubTab[]>(() => [
    { id: 'route', label: 'Route & map' },
    ...(props.packing !== null
        ? [
              {
                  id: 'packing',
                  label: 'Packing',
                  count: packingChecklist.unpackedCount.value,
              },
          ]
        : []),
    { id: 'weather', label: 'Weather' },
    ...(props.hotels !== null ? [{ id: 'hotels', label: 'Hotels' }] : []),
    ...(props.expenses !== null ? [{ id: 'expenses', label: 'Expenses' }] : []),
    ...(props.aiConfigured ? [{ id: 'assistant', label: 'AI assistant' }] : []),
]);

const activePanel = ref<PanelTab>('amenities');

const canEdit = computed(
    () =>
        !props.trip.is_closed &&
        (props.trip.is_owner || props.trip.collaborator_role === 'editor'),
);

const shareDialogOpen = ref(false);
const collaboratorEmail = ref('');
const collaboratorRole = ref<'viewer' | 'editor'>('viewer');
const addingCollaborator = ref(false);
const collaboratorError = ref<string | null>(null);

function addCollaborator(): void {
    addingCollaborator.value = true;
    collaboratorError.value = null;

    router.post(
        `/trips/${props.trip.id}/collaborators`,
        {
            email: collaboratorEmail.value,
            role: collaboratorRole.value,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                collaboratorEmail.value = '';
                collaboratorRole.value = 'viewer';
            },
            onError: (errors) => {
                collaboratorError.value = errors.email ?? null;
            },
            onFinish: () => {
                addingCollaborator.value = false;
            },
        },
    );
}

function collaboratorPath(email: string): string {
    return `/trips/${props.trip.id}/collaborators/${encodeURIComponent(email)}`;
}

function updateCollaboratorRole(
    email: string,
    role: 'viewer' | 'editor',
): void {
    router.patch(collaboratorPath(email), { role }, { preserveScroll: true });
}

function removeCollaborator(email: string): void {
    router.delete(collaboratorPath(email), {
        preserveScroll: true,
        onFinish: () => {
            collaboratorToRemove.value = null;
        },
    });
}

const collaboratorToRemove = ref<TripCollaborator | null>(null);

function confirmRemoveCollaborator(): void {
    if (collaboratorToRemove.value) {
        removeCollaborator(collaboratorToRemove.value.email);
    }
}

const isBicycleTrip = computed(
    () => props.trip.road_profile?.vehicle_class === 'bicycle',
);

const errors = computed(
    () => (page.props.errors as Record<string, string> | undefined) ?? {},
);

const hasRoute = computed(() => hasCalculatedRoute(props.trip.route));

const { routeChainLabels, routeMapPoints, hasMultiStopRoute } =
    useTripRouteStops({
        trip: props.trip,
        routeSummary: props.trip.route_summary,
    });

const { waitingForCover } = useTripCoverAutoRefresh();

const bannerExpanded = ref(false);

const hasRoutePolyline = computed(
    () => (props.trip.route?.polyline?.length ?? 0) >= 2,
);

const activeAmenityPlaces = computed(() => {
    if (!activeAmenityLayer.value || !props.trip.amenities_cache) {
        return [];
    }

    return props.trip.amenities_cache[activeAmenityLayer.value]?.places ?? [];
});

const vehicleLabel = computed(() =>
    optionLabel(props.vehicleClasses, props.trip.road_profile?.vehicle_class),
);

const fuelLabel = computed(() =>
    optionLabel(props.fuelTypes, props.trip.road_profile?.fuel_type),
);

const panelTabs = computed(() => {
    const tabs: Array<{
        id: PanelTab;
        label: string;
        count?: number;
    }> = [{ id: 'tools', label: 'Tools' }];

    if (hasRoute.value) {
        tabs.push({
            id: 'amenities',
            label: 'Amenities',
            count: props.amenityLayers.reduce(
                (total, layer) => total + amenityCount(layer),
                0,
            ),
        });
    }

    if (props.trip.suggested_breaks.length > 0) {
        tabs.push({
            id: 'breaks',
            label: 'Breaks',
            count: props.trip.suggested_breaks.length,
        });
    }

    if (props.trip.stops.length > 0) {
        tabs.push({
            id: 'stops',
            label: 'Stops',
            count: props.trip.stops.length,
        });
    }

    return tabs;
});

function optionLabel(options: TripOption[], value: string | undefined): string {
    return (
        options.find((option) => option.value === value)?.label ?? value ?? '—'
    );
}

function amenityCount(layer: string): number {
    return props.trip.amenities_cache?.[layer]?.places.length ?? 0;
}

function selectAmenityLayer(layer: string): void {
    activeAmenityLayer.value = layer;
    focusedAmenityPlaceKey.value = null;
}

async function copyAmenityPlace(place: RoadTripPlace): Promise<void> {
    const text = place.address?.trim() || place.name;

    try {
        await navigator.clipboard.writeText(text);
        copiedAmenityPlaceKey.value = amenityPlaceKey(place);
        window.setTimeout(() => {
            if (copiedAmenityPlaceKey.value === amenityPlaceKey(place)) {
                copiedAmenityPlaceKey.value = null;
            }
        }, 2000);
    } catch {
        copiedAmenityPlaceKey.value = null;
    }
}

function focusAmenityOnMap(place: RoadTripPlace): void {
    if (!activeAmenityLayer.value) {
        return;
    }

    focusedAmenityPlaceKey.value = amenityPlaceKey(place);
}

function clearAmenityLayer(): void {
    activeAmenityLayer.value = null;
    focusedAmenityPlaceKey.value = null;
}

function selectPanel(tab: PanelTab): void {
    activePanel.value = tab;
}

function handleFlash(event: Event): void {
    const flash = (event as CustomEvent).detail?.flash as
        { amenityLayer?: string } | undefined;
    const layer = flash?.amenityLayer;

    if (typeof layer === 'string' && layer !== '') {
        activeAmenityLayer.value = layer;
        focusedAmenityPlaceKey.value = null;
        activePanel.value = 'amenities';
        activeTab.value = 'route';
    }
}

let removeFlashListener: (() => void) | undefined;

onMounted(() => {
    removeFlashListener = router.on('flash', handleFlash);

    if (!hasRoute.value) {
        activePanel.value = 'tools';
    }
});

onUnmounted(() => {
    removeFlashListener?.();
});
</script>

<template>
    <Head :title="trip.title" />

    <div class="flex flex-1 flex-col gap-5 p-4 md:p-6">
        <TripClosedNotice v-if="trip.is_closed" :trip="trip" />
        <TripReviewPrompt v-if="trip.can_review" :trip-id="trip.id" />

        <div
            v-if="trip.is_owner && trip.visibility === 'public'"
            class="flex flex-wrap items-center justify-between gap-3 rounded-lg border bg-muted/30 p-4"
        >
            <div class="flex items-center gap-2">
                <TripBadge tone="teal" :icon="Globe">Open trip</TripBadge>
                <span class="text-sm text-muted-foreground">
                    This trip is public. Manage inquiries and join requests
                    below.
                </span>
            </div>
            <div class="flex gap-2">
                <Button variant="outline" size="sm" as-child>
                    <Link :href="inquiriesIndex(trip.id)">Inquiries</Link>
                </Button>
                <Button variant="outline" size="sm" as-child>
                    <Link :href="joinRequestsIndex(trip.id)"
                        >Join requests</Link
                    >
                </Button>
            </div>
        </div>

        <div
            v-if="trip.is_member"
            class="flex flex-wrap items-center justify-between gap-3 rounded-lg border bg-muted/30 p-4"
        >
            <div class="flex items-center gap-2">
                <TripBadge tone="violet" :icon="UsersRound">Member</TripBadge>
                <span class="text-sm text-muted-foreground">
                    You joined this trip as a member.
                </span>
            </div>
            <Form v-bind="leaveTrip.form(trip.id)" v-slot="{ processing }">
                <Button
                    type="submit"
                    variant="outline"
                    size="sm"
                    :disabled="processing"
                >
                    Leave trip
                </Button>
            </Form>
        </div>

        <TripCoverPlaceholder
            v-if="!trip.cover_image_url"
            :exhausted="Boolean(trip.cover_image_exhausted)"
            :pending="waitingForCover"
            :sync-cover-form="RoadTripController.syncCover.form(trip.id)"
            :upload-cover-form="RoadTripController.uploadCover.form(trip.id)"
            :can-edit="canEdit"
            class="-mx-4 md:-mx-6"
        />

        <div
            v-else
            class="relative -mx-4 overflow-hidden rounded-2xl border border-border/70 shadow-md md:-mx-6"
            :class="bannerExpanded ? 'bg-muted/30' : ''"
        >
            <div
                :class="
                    cn(
                        'w-full overflow-hidden',
                        bannerExpanded
                            ? 'aspect-[21/9] min-h-[13rem] sm:min-h-[16rem] lg:min-h-[20rem]'
                            : 'h-36 md:h-44',
                    )
                "
            >
                <img
                    :key="`${trip.cover_image_version}-${trip.cover_image_url}`"
                    :src="trip.cover_image_url"
                    :alt="`${trip.title} cover`"
                    width="1920"
                    height="900"
                    fetchpriority="high"
                    decoding="async"
                    :class="
                        cn(
                            'size-full',
                            bannerExpanded
                                ? 'object-contain object-center'
                                : 'object-cover',
                        )
                    "
                />
            </div>
            <div
                class="pointer-events-none absolute inset-0 bg-gradient-to-t from-background/80 via-transparent to-transparent"
            />
            <div class="absolute top-3 right-3 z-10 flex items-center gap-2">
                <TripCoverRegenerateButton
                    v-if="canEdit"
                    :form-binding="RoadTripController.syncCover.form(trip.id)"
                    :has-cover="true"
                    :exhausted="Boolean(trip.cover_image_exhausted)"
                    variant="secondary"
                    size="icon"
                    :class="
                        cn('size-8 shadow-sm', tripActionColors.anotherPhoto)
                    "
                />
                <TripCoverUploadButton
                    v-if="canEdit"
                    :form-binding="RoadTripController.uploadCover.form(trip.id)"
                    variant="secondary"
                    size="icon"
                    :class="
                        cn('size-8 shadow-sm', tripActionColors.uploadPhoto)
                    "
                />
                <Button
                    type="button"
                    variant="secondary"
                    size="icon"
                    :class="
                        cn('size-8 shadow-sm', tripActionColors.expandPhoto)
                    "
                    :title="
                        bannerExpanded ? 'Collapse banner' : 'Expand banner'
                    "
                    @click="bannerExpanded = !bannerExpanded"
                >
                    <Minimize2 v-if="bannerExpanded" class="size-4" />
                    <Maximize2 v-else class="size-4" />
                </Button>
            </div>
        </div>

        <p
            v-if="trip.cover_image_url && trip.cover_image_source_label"
            class="-mt-2 text-xs text-muted-foreground"
        >
            Photo: {{ trip.cover_image_source_label }}
        </p>

        <div class="space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <Button variant="ghost" size="sm" class="-ml-2 h-8" as-child>
                    <Link :href="roadTripsIndex()">
                        <ArrowLeft class="mr-1 size-4" />
                        Road trips
                    </Link>
                </Button>
                <div class="flex flex-wrap items-center gap-2">
                    <Button
                        v-if="trip.is_owner && !trip.is_closed"
                        variant="outline"
                        size="sm"
                        :class="tripActionColors.share"
                        @click="shareDialogOpen = true"
                    >
                        <UserPlus class="mr-1.5 size-4" />
                        Share
                    </Button>
                    <TripCopyButton
                        v-if="trip.is_owner || trip.collaborator_role"
                        :action="copyTrip(trip.id)"
                        :title="trip.title"
                        :start-date="trip.start_date"
                        :travelers="trip.travelers"
                        :is-own-trip="trip.is_owner"
                        :button-class="tripActionColors.copy"
                        variant="outline"
                        size="sm"
                    />
                    <TripDownloadMenu
                        :trip-id="trip.id"
                        size="sm"
                        :button-class="tripActionColors.download"
                    />
                    <TripCloseButton
                        v-if="trip.is_owner && !trip.is_closed"
                        :trip="trip"
                        size="sm"
                    />
                    <TripReopenButton
                        v-if="trip.is_owner && trip.is_closed"
                        :trip-id="trip.id"
                        :button-class="tripActionColors.reopen"
                        variant="outline"
                        size="sm"
                    />
                    <Button
                        v-if="canEdit"
                        variant="outline"
                        size="sm"
                        as-child
                        :class="tripActionColors.edit"
                    >
                        <Link :href="edit(trip.id)">
                            <Pencil class="mr-1.5 size-4" />
                            Edit trip
                        </Link>
                    </Button>
                </div>
            </div>

            <Dialog v-model:open="shareDialogOpen">
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Share "{{ trip.title }}"</DialogTitle>
                        <DialogDescription>
                            Send a view-only link, or invite a TripPilot user to
                            view or edit.
                        </DialogDescription>
                    </DialogHeader>

                    <TripShareLinkPanel
                        :trip-id="trip.id"
                        :trip-title="trip.title"
                        :share-url="trip.share_url ?? null"
                    />

                    <p class="border-t pt-4 text-sm font-medium">
                        Invite by email
                    </p>

                    <form class="space-y-4" @submit.prevent="addCollaborator">
                        <div class="flex items-end gap-2">
                            <div class="flex-1 space-y-1.5">
                                <Label for="road-trip-collaborator-email"
                                    >Email</Label
                                >
                                <Input
                                    id="road-trip-collaborator-email"
                                    v-model="collaboratorEmail"
                                    type="email"
                                    required
                                    placeholder="teammate@example.com"
                                />
                                <p
                                    v-if="collaboratorError"
                                    class="text-sm text-destructive"
                                >
                                    {{ collaboratorError }}
                                </p>
                            </div>
                            <div
                                class="flex rounded-md border border-input p-0.5"
                            >
                                <Button
                                    type="button"
                                    size="sm"
                                    :variant="
                                        collaboratorRole === 'viewer'
                                            ? 'default'
                                            : 'ghost'
                                    "
                                    @click="collaboratorRole = 'viewer'"
                                >
                                    Viewer
                                </Button>
                                <Button
                                    type="button"
                                    size="sm"
                                    :variant="
                                        collaboratorRole === 'editor'
                                            ? 'default'
                                            : 'ghost'
                                    "
                                    @click="collaboratorRole = 'editor'"
                                >
                                    Editor
                                </Button>
                            </div>
                        </div>
                        <Button
                            type="submit"
                            class="w-full"
                            :disabled="addingCollaborator"
                        >
                            <UserPlus class="mr-2 size-4" />
                            Add collaborator
                        </Button>
                    </form>

                    <div v-if="trip.collaborators.length > 0" class="space-y-2">
                        <p class="text-sm font-medium">People with access</p>
                        <div
                            v-for="collaborator in trip.collaborators"
                            :key="collaborator.email"
                            class="flex items-center justify-between gap-2 rounded-md border border-border/60 bg-card/60 px-3 py-2"
                        >
                            <div class="min-w-0">
                                <p
                                    class="flex items-center gap-1.5 truncate text-sm font-medium"
                                >
                                    {{
                                        collaborator.name ?? collaborator.email
                                    }}
                                    <TripBadge
                                        v-if="collaborator.status === 'pending'"
                                        tone="amber"
                                        size="sm"
                                        dot
                                    >
                                        Pending
                                    </TripBadge>
                                </p>
                                <p
                                    class="truncate text-xs text-muted-foreground"
                                >
                                    {{ collaborator.email }}
                                </p>
                            </div>
                            <div class="flex shrink-0 items-center gap-2">
                                <div
                                    class="flex rounded-md border border-input p-0.5"
                                >
                                    <Button
                                        type="button"
                                        size="sm"
                                        :variant="
                                            collaborator.role === 'viewer'
                                                ? 'default'
                                                : 'ghost'
                                        "
                                        @click="
                                            updateCollaboratorRole(
                                                collaborator.email,
                                                'viewer',
                                            )
                                        "
                                    >
                                        Viewer
                                    </Button>
                                    <Button
                                        type="button"
                                        size="sm"
                                        :variant="
                                            collaborator.role === 'editor'
                                                ? 'default'
                                                : 'ghost'
                                        "
                                        @click="
                                            updateCollaboratorRole(
                                                collaborator.email,
                                                'editor',
                                            )
                                        "
                                    >
                                        Editor
                                    </Button>
                                </div>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    class="size-8 text-destructive hover:bg-destructive/10 hover:text-destructive"
                                    :title="`Remove ${collaborator.name ?? collaborator.email}`"
                                    @click="collaboratorToRemove = collaborator"
                                >
                                    <X class="size-4" />
                                </Button>
                            </div>
                        </div>
                    </div>
                </DialogContent>
            </Dialog>

            <Dialog
                :open="collaboratorToRemove !== null"
                @update:open="
                    (open) => {
                        if (!open) collaboratorToRemove = null;
                    }
                "
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Remove access?</DialogTitle>
                        <DialogDescription>
                            <template v-if="collaboratorToRemove">
                                "{{
                                    collaboratorToRemove.name ??
                                    collaboratorToRemove.email
                                }}" will no longer be able to
                                {{
                                    collaboratorToRemove.status === 'pending'
                                        ? 'accept this invite and access'
                                        : 'view or edit'
                                }}
                                "{{ trip.title }}".
                            </template>
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <DialogClose as-child>
                            <Button variant="outline">Cancel</Button>
                        </DialogClose>
                        <Button
                            type="button"
                            variant="destructive"
                            @click="confirmRemoveCollaborator"
                        >
                            Remove access
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            <div
                class="grid grid-cols-1 items-start gap-x-8 gap-y-3 rounded-2xl border border-white/70 bg-linear-to-br from-amber-50 via-orange-50 to-rose-100 p-5 shadow-lg shadow-orange-500/10 sm:p-6 md:grid-cols-[minmax(0,1fr)_auto] dark:border-white/10 dark:from-amber-500/15 dark:via-orange-500/10 dark:to-rose-500/15 dark:shadow-black/20"
            >
                <div class="min-w-0 space-y-1">
                    <h1 class="text-2xl font-bold tracking-tight md:text-3xl">
                        <span class="brand-gradient-text">{{
                            trip.title
                        }}</span>
                    </h1>

                    <div
                        class="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm"
                    >
                        <template v-if="hasMultiStopRoute">
                            <template
                                v-for="(label, index) in routeChainLabels"
                                :key="`${label}-${index}`"
                            >
                                <span
                                    v-if="index > 0"
                                    class="inline-flex items-center gap-1 text-muted-foreground"
                                >
                                    <span class="h-px w-4 bg-border sm:w-6" />
                                    <Route
                                        class="size-3.5 shrink-0 text-teal-600"
                                    />
                                    <span class="h-px w-4 bg-border sm:w-6" />
                                </span>
                                <span class="font-medium text-foreground">
                                    {{ label }}
                                </span>
                            </template>
                        </template>
                        <template v-else>
                            <span class="font-medium text-foreground">
                                {{ locationLabel(trip.origin) || 'Origin' }}
                            </span>
                            <span
                                class="inline-flex items-center gap-1 text-muted-foreground"
                            >
                                <span class="h-px w-6 bg-border sm:w-10" />
                                <Route
                                    class="size-3.5 shrink-0 text-teal-600"
                                />
                                <span class="h-px w-6 bg-border sm:w-10" />
                            </span>
                            <span class="font-medium text-foreground">
                                {{
                                    locationLabel(trip.destination) ||
                                    'Destination'
                                }}
                            </span>
                        </template>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5 pt-1">
                        <TripBadge :icon="isBicycleTrip ? Bike : Car">
                            {{ vehicleLabel }}
                        </TripBadge>
                        <TripBadge
                            v-if="
                                !isBicycleTrip && trip.road_profile?.fuel_type
                            "
                            tone="emerald"
                            :icon="Zap"
                        >
                            {{ fuelLabel }}
                        </TripBadge>
                        <TripBadge
                            v-if="hasRoute && trip.route!.has_tolls"
                            tone="amber"
                            :icon="Coins"
                        >
                            Tolls on route
                        </TripBadge>
                        <TripBadge
                            v-if="!trip.is_owner"
                            tone="teal"
                            :icon="UserPlus"
                            class="capitalize"
                        >
                            Invited · {{ trip.collaborator_role }}
                        </TripBadge>
                    </div>

                    <div
                        v-if="!trip.is_owner && trip.owner"
                        class="text-sm text-muted-foreground"
                    >
                        <p>
                            Invited by
                            <span class="font-medium text-foreground">{{
                                trip.owner.name ?? trip.owner.email
                            }}</span>
                        </p>
                        <p v-if="trip.owner.name" class="text-xs">
                            {{ trip.owner.email }}
                        </p>
                    </div>
                </div>

                <div
                    v-if="hasRoute"
                    class="flex shrink-0 flex-col gap-3 md:items-end"
                >
                    <div
                        class="flex flex-wrap items-center gap-4 text-sm md:justify-end"
                    >
                        <div class="text-left md:text-right">
                            <p
                                class="text-[10px] font-semibold tracking-wide text-muted-foreground uppercase"
                            >
                                Distance
                            </p>
                            <p
                                class="mt-0.5 flex items-center gap-1.5 font-semibold md:justify-end"
                            >
                                <Navigation class="size-3.5 text-teal-600" />
                                {{
                                    formatDrivingDistance(
                                        trip.route!.distance_km,
                                    )
                                }}
                            </p>
                        </div>
                        <div class="text-left md:text-right">
                            <p
                                class="text-[10px] font-semibold tracking-wide text-muted-foreground uppercase"
                            >
                                Drive time
                            </p>
                            <p
                                class="mt-0.5 flex items-center gap-1.5 font-semibold md:justify-end"
                            >
                                <Clock class="size-3.5 text-sky-600" />
                                {{
                                    formatDrivingDuration(
                                        trip.route!.duration_seconds,
                                    )
                                }}
                            </p>
                        </div>
                    </div>

                    <div
                        class="flex flex-wrap items-center gap-2 md:justify-end"
                    >
                        <Form
                            v-if="canEdit"
                            v-bind="
                                RoadTripController.computeRoute.form(trip.id)
                            "
                            v-slot="{ processing }"
                            class="relative"
                        >
                            <FormSavingOverlay
                                :show="processing"
                                message="Recalculating..."
                            />
                            <Button
                                type="submit"
                                size="sm"
                                variant="outline"
                                :disabled="processing || !mapsConfigured"
                            >
                                <Spinner v-if="processing" class="mr-1.5" />
                                <RefreshCw v-else class="mr-1.5 size-4" />
                                Recalculate route
                            </Button>
                        </Form>

                        <Form
                            v-if="canEdit"
                            v-bind="
                                RoadTripController.suggestBreaks.form(trip.id)
                            "
                            v-slot="{ processing }"
                            class="relative"
                        >
                            <FormSavingOverlay
                                :show="processing"
                                message="Finding breaks..."
                            />
                            <Button
                                type="submit"
                                size="sm"
                                :disabled="
                                    processing || !hasRoute || !aiConfigured
                                "
                                @click="
                                    guardSubmit(
                                        'road_break_suggestions',
                                        $event,
                                    )
                                "
                            >
                                <Spinner v-if="processing" class="mr-1.5" />
                                <Sparkles v-else class="mr-1.5 size-4" />
                                Suggest breaks with AI
                                <span
                                    v-if="breakSuggestionCostLabel"
                                    class="opacity-80"
                                >
                                    · {{ breakSuggestionCostLabel }}
                                </span>
                            </Button>
                        </Form>
                    </div>
                </div>
            </div>

            <InputError :message="errors.route" />
            <InputError :message="errors.ai" />
            <InputError :message="errors.stop" />
        </div>

        <TripHubTabs v-model:active="activeTab" :tabs="detailTabs" />

        <div
            v-if="activeTab === 'route'"
            class="trip-hub-panel flex flex-col gap-5"
        >
            <TripHubPanelHeader tab-id="route" title="Route &amp; map" />

            <Alert v-if="!mapsConfigured">
                <MapPin class="size-4" />
                <AlertTitle>Maps unavailable</AlertTitle>
                <AlertDescription>
                    Route calculation and amenities along your drive are not
                    available right now.
                </AlertDescription>
            </Alert>

            <div
                class="overflow-hidden rounded-2xl border border-border/70 bg-card shadow-xl shadow-teal-500/5"
            >
                <div
                    class="relative min-h-[420px] sm:min-h-[480px] lg:min-h-[540px]"
                >
                    <RoadTripMap
                        :origin="trip.origin"
                        :destination="trip.destination"
                        :route="trip.route"
                        :city-points="hasMultiStopRoute ? routeMapPoints : []"
                        :stops="trip.stops"
                        :suggested-breaks="trip.suggested_breaks"
                        :amenity-places="activeAmenityPlaces"
                        :active-amenity-layer="activeAmenityLayer"
                        :focused-amenity-place-key="focusedAmenityPlaceKey"
                    />

                    <div
                        v-if="activeAmenityLayer"
                        class="absolute top-3 left-3 z-[1000] flex max-w-[min(100%-1.5rem,20rem)] items-center gap-2 rounded-xl border border-white/20 bg-background/90 px-3 py-2 text-sm shadow-lg backdrop-blur-md"
                    >
                        <span
                            class="inline-flex size-7 shrink-0 items-center justify-center rounded-full text-xs text-white"
                            :style="{
                                backgroundColor:
                                    amenityLayerStyle(activeAmenityLayer).color,
                            }"
                        >
                            {{ amenityLayerStyle(activeAmenityLayer).glyph }}
                        </span>
                        <span class="min-w-0 flex-1 truncate font-medium">
                            {{
                                amenityLayerLabels[activeAmenityLayer] ??
                                activeAmenityLayer
                            }}
                            ({{ activeAmenityPlaces.length }})
                        </span>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            class="size-8 shrink-0"
                            title="Hide layer"
                            @click="clearAmenityLayer()"
                        >
                            <EyeOff class="size-4" />
                        </Button>
                    </div>
                </div>

                <p
                    v-if="!hasRoutePolyline && hasRoute"
                    class="border-t border-border/60 px-4 py-2.5 text-xs text-muted-foreground"
                >
                    Distance and drive time are saved, but the map line is
                    missing. Click <strong>Recalculate</strong> to redraw it.
                </p>
            </div>

            <div
                class="overflow-hidden rounded-2xl border border-border/70 bg-card shadow-sm"
            >
                <div
                    class="flex gap-1 overflow-x-auto border-b border-border/60 bg-muted/20 p-1.5"
                    role="tablist"
                >
                    <button
                        v-for="tab in panelTabs"
                        :key="tab.id"
                        type="button"
                        role="tab"
                        :aria-selected="activePanel === tab.id"
                        :class="
                            cn(
                                'inline-flex shrink-0 items-center gap-2 rounded-lg px-4 py-2.5 text-sm font-medium transition-colors',
                                activePanel === tab.id
                                    ? 'bg-background text-foreground shadow-sm'
                                    : 'text-muted-foreground hover:bg-background/60 hover:text-foreground',
                            )
                        "
                        @click="selectPanel(tab.id)"
                    >
                        {{ tab.label }}
                        <Badge
                            v-if="tab.count !== undefined && tab.count > 0"
                            variant="secondary"
                            class="h-5 min-w-5 justify-center px-1.5 text-[10px]"
                        >
                            {{ tab.count }}
                        </Badge>
                    </button>
                </div>

                <div class="p-4 md:p-5">
                    <div v-show="activePanel === 'tools'" class="space-y-4">
                        <div>
                            <h2 class="text-base font-semibold">Route tools</h2>
                            <p class="mt-1 text-sm text-muted-foreground">
                                {{
                                    canEdit
                                        ? 'Recalculate your route after changing stops, or let AI suggest fuel, food, and rest breaks along the way.'
                                        : 'You can view this route but not change it.'
                                }}
                            </p>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <Form
                                v-if="canEdit"
                                v-bind="
                                    RoadTripController.computeRoute.form(
                                        trip.id,
                                    )
                                "
                                v-slot="{ processing }"
                                class="relative"
                            >
                                <FormSavingOverlay
                                    :show="processing"
                                    message="Recalculating route..."
                                />
                                <button
                                    type="submit"
                                    class="flex w-full items-start gap-3 rounded-xl border border-border/60 bg-muted/10 p-4 text-left transition-colors hover:border-teal-500/40 hover:bg-teal-500/5 disabled:opacity-50"
                                    :disabled="processing || !mapsConfigured"
                                >
                                    <span
                                        class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-teal-500/15 text-teal-600"
                                    >
                                        <Spinner
                                            v-if="processing"
                                            class="size-5"
                                        />
                                        <RefreshCw v-else class="size-5" />
                                    </span>
                                    <span>
                                        <span class="block font-medium">
                                            Recalculate route
                                        </span>
                                        <span
                                            class="mt-0.5 block text-xs text-muted-foreground"
                                        >
                                            Refresh distance, time, and map line
                                        </span>
                                    </span>
                                </button>
                            </Form>

                            <Form
                                v-if="canEdit"
                                v-bind="
                                    RoadTripController.suggestBreaks.form(
                                        trip.id,
                                    )
                                "
                                v-slot="{ processing }"
                                class="relative"
                            >
                                <FormSavingOverlay
                                    :show="processing"
                                    message="Finding break suggestions..."
                                />
                                <button
                                    type="submit"
                                    class="flex w-full items-start gap-3 rounded-xl border border-border/60 bg-muted/10 p-4 text-left transition-colors hover:border-violet-500/40 hover:bg-violet-500/5 disabled:opacity-50"
                                    :disabled="
                                        processing || !hasRoute || !aiConfigured
                                    "
                                    @click="
                                        guardSubmit(
                                            'road_break_suggestions',
                                            $event,
                                        )
                                    "
                                >
                                    <span
                                        class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-violet-500/15 text-violet-600"
                                    >
                                        <Spinner
                                            v-if="processing"
                                            class="size-5"
                                        />
                                        <Sparkles v-else class="size-5" />
                                    </span>
                                    <span>
                                        <span class="block font-medium">
                                            Suggest breaks with AI
                                            <span
                                                v-if="breakSuggestionCostLabel"
                                                class="font-normal text-muted-foreground"
                                            >
                                                · {{ breakSuggestionCostLabel }}
                                            </span>
                                        </span>
                                        <span
                                            class="mt-0.5 block text-xs text-muted-foreground"
                                        >
                                            Fuel, meals, and rest stops on your
                                            route
                                        </span>
                                    </span>
                                </button>
                            </Form>
                        </div>
                    </div>

                    <div v-show="activePanel === 'amenities'" class="space-y-4">
                        <div>
                            <h2 class="text-base font-semibold">
                                Amenities along route
                            </h2>
                            <p class="mt-1 text-sm text-muted-foreground">
                                Choose a category on the left, then browse
                                places on the right. Use the map icon to
                                highlight a place on the map above.
                                <span v-if="isBicycleTrip">
                                    Bicycle trips hide fuel, EV, and parking.
                                </span>
                            </p>
                        </div>

                        <div
                            class="grid grid-cols-1 gap-4 lg:grid-cols-[minmax(10rem,13rem)_minmax(0,1fr)]"
                        >
                            <nav
                                class="flex flex-col gap-1 rounded-xl border border-border/60 bg-muted/10 p-1.5"
                                aria-label="Amenity categories"
                            >
                                <div
                                    v-for="layer in amenityLayers"
                                    :key="layer"
                                    :class="
                                        cn(
                                            'flex items-center gap-1 rounded-lg transition-colors',
                                            activeAmenityLayer === layer
                                                ? 'bg-background shadow-sm ring-1 ring-teal-500/30'
                                                : 'hover:bg-background/70',
                                        )
                                    "
                                >
                                    <button
                                        type="button"
                                        class="flex min-w-0 flex-1 items-center gap-2 px-2 py-2 text-left"
                                        @click="selectAmenityLayer(layer)"
                                    >
                                        <span
                                            class="inline-flex size-8 shrink-0 items-center justify-center rounded-md text-sm text-white shadow-sm"
                                            :style="{
                                                backgroundColor:
                                                    amenityLayerStyle(layer)
                                                        .color,
                                            }"
                                        >
                                            {{ amenityLayerStyle(layer).glyph }}
                                        </span>
                                        <span class="min-w-0 flex-1">
                                            <span
                                                class="block truncate text-xs leading-tight font-medium"
                                            >
                                                {{
                                                    amenityLayerLabels[layer] ??
                                                    layer
                                                }}
                                            </span>
                                            <span
                                                class="mt-0.5 block text-[10px] text-muted-foreground"
                                            >
                                                {{
                                                    amenityCount(layer) > 0
                                                        ? `${amenityCount(layer)} places`
                                                        : 'Not loaded'
                                                }}
                                            </span>
                                        </span>
                                    </button>

                                    <Form
                                        v-bind="
                                            RoadTripController.amenities.form(
                                                trip.id,
                                                { query: { layer } },
                                            )
                                        "
                                        v-slot="{ processing }"
                                        class="shrink-0 pr-1"
                                    >
                                        <Button
                                            type="submit"
                                            variant="ghost"
                                            size="icon"
                                            class="size-7"
                                            :title="
                                                amenityCount(layer) > 0
                                                    ? 'Refresh'
                                                    : 'Load'
                                            "
                                            :disabled="
                                                processing || !mapsConfigured
                                            "
                                        >
                                            <Spinner
                                                v-if="processing"
                                                class="size-3.5"
                                            />
                                            <RefreshCw
                                                v-else
                                                class="size-3.5"
                                            />
                                        </Button>
                                    </Form>
                                </div>
                            </nav>

                            <div
                                class="min-w-0 overflow-hidden rounded-xl border border-border/60 bg-muted/5"
                            >
                                <div
                                    class="border-b border-border/60 bg-muted/20 px-4 py-3"
                                >
                                    <p
                                        v-if="activeAmenityLayer"
                                        class="text-sm font-medium"
                                    >
                                        {{
                                            amenityLayerLabels[
                                                activeAmenityLayer
                                            ] ?? activeAmenityLayer
                                        }}
                                        <span
                                            class="font-normal text-muted-foreground"
                                        >
                                            ({{ activeAmenityPlaces.length }})
                                        </span>
                                    </p>
                                    <p
                                        v-else
                                        class="text-sm text-muted-foreground"
                                    >
                                        Select an amenity category
                                    </p>
                                </div>

                                <div
                                    v-if="!activeAmenityLayer"
                                    class="px-4 py-10 text-center text-sm text-muted-foreground"
                                >
                                    Pick a category from the left to see places
                                    along your route.
                                </div>

                                <div
                                    v-else-if="activeAmenityPlaces.length === 0"
                                    class="px-4 py-10 text-center text-sm text-muted-foreground"
                                >
                                    No places loaded yet. Click the refresh
                                    button next to
                                    {{
                                        amenityLayerLabels[
                                            activeAmenityLayer
                                        ] ?? activeAmenityLayer
                                    }}
                                    to fetch results.
                                </div>

                                <ul
                                    v-else
                                    class="max-h-[calc(9*4.75rem)] divide-y divide-border/60 overflow-y-auto"
                                >
                                    <li
                                        v-for="place in activeAmenityPlaces"
                                        :key="amenityPlaceKey(place)"
                                        :class="
                                            cn(
                                                'flex items-start gap-3 px-4 py-3 transition-colors',
                                                focusedAmenityPlaceKey ===
                                                    amenityPlaceKey(place) &&
                                                    'bg-teal-500/5',
                                            )
                                        "
                                    >
                                        <span
                                            class="mt-0.5 inline-flex size-7 shrink-0 items-center justify-center rounded-full text-xs text-white"
                                            :style="{
                                                backgroundColor:
                                                    amenityLayerStyle(
                                                        activeAmenityLayer,
                                                    ).color,
                                            }"
                                        >
                                            {{
                                                amenityLayerStyle(
                                                    activeAmenityLayer,
                                                ).glyph
                                            }}
                                        </span>

                                        <div class="min-w-0 flex-1">
                                            <p class="text-sm font-medium">
                                                {{ place.name }}
                                            </p>
                                            <p
                                                v-if="place.address"
                                                class="mt-1 text-xs leading-relaxed text-muted-foreground"
                                            >
                                                {{ place.address }}
                                            </p>
                                            <Badge
                                                v-if="
                                                    amenityRouteZoneLabel(
                                                        place.route_zone,
                                                    )
                                                "
                                                variant="outline"
                                                class="mt-2 h-5 px-1.5 text-[10px] font-normal"
                                            >
                                                {{
                                                    amenityRouteZoneLabel(
                                                        place.route_zone,
                                                    )
                                                }}
                                            </Badge>
                                        </div>

                                        <div
                                            class="flex shrink-0 items-center gap-1"
                                        >
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                class="size-8"
                                                title="Copy address"
                                                @click="copyAmenityPlace(place)"
                                            >
                                                <Check
                                                    v-if="
                                                        copiedAmenityPlaceKey ===
                                                        amenityPlaceKey(place)
                                                    "
                                                    class="size-4 text-teal-600"
                                                />
                                                <Copy v-else class="size-4" />
                                            </Button>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                class="size-8"
                                                title="Show on map"
                                                @click="
                                                    focusAmenityOnMap(place)
                                                "
                                            >
                                                <MapIcon class="size-4" />
                                            </Button>
                                        </div>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div v-show="activePanel === 'breaks'" class="space-y-4">
                        <div>
                            <h2 class="text-base font-semibold">
                                Suggested breaks
                            </h2>
                            <p class="mt-1 text-sm text-muted-foreground">
                                AI-recommended stops along your route. Add any
                                to your trip.
                            </p>
                        </div>

                        <div class="grid gap-3 lg:grid-cols-2">
                            <article
                                v-for="breakItem in trip.suggested_breaks"
                                :key="breakItem.id"
                                class="flex flex-col rounded-xl border border-border/60 bg-muted/10 p-4"
                            >
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-medium">
                                        {{ breakItem.title }}
                                    </span>
                                    <Badge variant="secondary">
                                        {{ breakKindLabel(breakItem.kind) }}
                                    </Badge>
                                </div>
                                <p
                                    v-if="breakDisplayReason(breakItem.reason)"
                                    class="mt-2 text-sm leading-relaxed text-muted-foreground"
                                >
                                    {{ breakDisplayReason(breakItem.reason) }}
                                </p>
                                <p
                                    v-if="breakItem.address"
                                    class="mt-2 text-xs text-muted-foreground"
                                >
                                    {{ breakItem.address }}
                                </p>

                                <Form
                                    v-if="canEdit"
                                    v-bind="
                                        RoadTripController.acceptBreak.form(
                                            trip.id,
                                        )
                                    "
                                    v-slot="{ processing }"
                                    class="mt-4"
                                >
                                    <input
                                        type="hidden"
                                        name="break_id"
                                        :value="breakItem.id"
                                    />
                                    <Button
                                        type="submit"
                                        variant="outline"
                                        size="sm"
                                        class="w-full sm:w-auto"
                                        :disabled="processing"
                                    >
                                        <Spinner
                                            v-if="processing"
                                            class="mr-1.5"
                                        />
                                        Add as stop
                                        <ArrowRight class="ml-1.5 size-4" />
                                    </Button>
                                </Form>
                            </article>
                        </div>
                    </div>

                    <div v-show="activePanel === 'stops'" class="space-y-4">
                        <div>
                            <h2 class="text-base font-semibold">Your stops</h2>
                            <p class="mt-1 text-sm text-muted-foreground">
                                Planned stops on this road trip, in order.
                            </p>
                        </div>

                        <ol
                            class="space-y-0 divide-y divide-border/60 rounded-xl border border-border/60"
                        >
                            <li
                                v-for="(stop, index) in trip.stops"
                                :key="`${stop.label}-${index}`"
                                class="flex items-start gap-3 bg-muted/5 p-4"
                            >
                                <span
                                    class="flex size-8 shrink-0 items-center justify-center rounded-full bg-teal-500/15 text-sm font-bold text-teal-700 dark:text-teal-300"
                                >
                                    {{ index + 1 }}
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="font-medium">{{ stop.label }}</p>
                                    <p
                                        v-if="stopDisplayAddress(stop)"
                                        class="mt-1 text-sm text-muted-foreground"
                                    >
                                        {{ stopDisplayAddress(stop) }}
                                    </p>
                                    <p
                                        v-if="breakDisplayReason(stop.notes)"
                                        class="mt-1 text-xs text-muted-foreground"
                                    >
                                        {{ breakDisplayReason(stop.notes) }}
                                    </p>
                                </div>
                                <Form
                                    v-if="canEdit"
                                    v-bind="
                                        RoadTripController.removeStop.form(
                                            trip.id,
                                        )
                                    "
                                    v-slot="{ processing }"
                                    class="relative shrink-0"
                                >
                                    <FormSavingOverlay
                                        :show="processing"
                                        message="Removing stop..."
                                    />
                                    <input
                                        type="hidden"
                                        name="stop_index"
                                        :value="index"
                                    />
                                    <Button
                                        type="submit"
                                        variant="ghost"
                                        size="icon"
                                        class="size-8 text-muted-foreground hover:text-destructive"
                                        title="Remove stop"
                                        :disabled="processing"
                                    >
                                        <Spinner
                                            v-if="processing"
                                            class="size-4"
                                        />
                                        <Trash2 v-else class="size-4" />
                                    </Button>
                                </Form>
                            </li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <div
            v-if="activeTab === 'weather'"
            class="trip-hub-panel flex flex-col gap-5"
        >
            <TripHubPanelHeader tab-id="weather" title="Weather" />

            <TripWeatherCard :weather="weather" class="h-auto" />
        </div>

        <div
            v-if="activeTab === 'hotels'"
            class="trip-hub-panel flex flex-col gap-5"
        >
            <TripHubPanelHeader tab-id="hotels" title="Hotels" />

            <TripHubHotels
                v-if="hotels !== null"
                :trip-id="trip.id"
                :hotels="hotels"
            />
        </div>

        <div
            v-if="activeTab === 'packing'"
            class="trip-hub-panel flex flex-col gap-5"
        >
            <TripHubPanelHeader tab-id="packing" title="Packing" />

            <TripHubPackingList
                v-if="packing !== null"
                :checklist="packingChecklist"
                :read-only="trip.is_closed"
            />
        </div>

        <div
            v-if="activeTab === 'expenses'"
            class="trip-hub-panel flex flex-col gap-5"
        >
            <TripHubPanelHeader tab-id="expenses" title="Expenses" />

            <TripHubExpenses
                v-if="expenses !== null"
                :trip-id="trip.id"
                :expenses="expenses"
            />
        </div>

        <div
            v-if="activeTab === 'assistant'"
            class="trip-hub-panel flex flex-col gap-5"
        >
            <TripHubPanelHeader tab-id="assistant" title="AI assistant" />

            <TripChatPanel
                v-if="aiConfigured"
                :trip="trip"
                :ai-configured="aiConfigured"
                :rag-coverage="ragCoverage"
                :can-edit="canEdit"
                variant="road"
            />
        </div>
    </div>
</template>
