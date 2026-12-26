<script setup lang="ts">
import { Form, Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Globe,
    Heart,
    Maximize2,
    Minimize2,
    Pencil,
    Trash2,
    UserPlus,
    UsersRound,
    X,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import TripController from '@/actions/App/Http/Controllers/TripController';
import FormSavingOverlay from '@/components/FormSavingOverlay.vue';
import LocationCoordinatesAlert from '@/components/LocationCoordinatesAlert.vue';
import PageHeader from '@/components/PageHeader.vue';
import TripChatPanel from '@/components/trip-hub/TripChatPanel.vue';
import TripHubAirports from '@/components/trip-hub/TripHubAirports.vue';
import TripHubAtAGlance from '@/components/trip-hub/TripHubAtAGlance.vue';
import TripHubExpenses from '@/components/trip-hub/TripHubExpenses.vue';
import TripHubHotels from '@/components/trip-hub/TripHubHotels.vue';
import TripHubItinerarySection from '@/components/trip-hub/TripHubItinerarySection.vue';
import TripHubOpenTripSection from '@/components/trip-hub/TripHubOpenTripSection.vue';
import TripHubPackingList from '@/components/trip-hub/TripHubPackingList.vue';
import TripHubPanelHeader from '@/components/trip-hub/TripHubPanelHeader.vue';
import TripHubPracticalSection from '@/components/trip-hub/TripHubPracticalSection.vue';
import TripHubPublicTransport from '@/components/trip-hub/TripHubPublicTransport.vue';
import TripHubRouteOverview from '@/components/trip-hub/TripHubRouteOverview.vue';
import TripHubTabs from '@/components/trip-hub/TripHubTabs.vue';
import type { TripHubTab } from '@/components/trip-hub/TripHubTabs.vue';
import TripHubTrainTimings from '@/components/trip-hub/TripHubTrainTimings.vue';
import TripHubUsefulLinks from '@/components/trip-hub/TripHubUsefulLinks.vue';
import TripBadge from '@/components/TripBadge.vue';
import TripBadges from '@/components/TripBadges.vue';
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
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Skeleton } from '@/components/ui/skeleton';
import { usePackingItems } from '@/composables/usePackingItems';
import { useTripCoverAutoRefresh } from '@/composables/useTripCoverAutoRefresh';
import { normalizeBudgetBreakdown } from '@/lib/budget';
import { tripActionColors } from '@/lib/tripActionColors';
import { cn } from '@/lib/utils';
import {
    copy as copyTrip,
    edit,
    index as tripsIndex,
    leave as leaveTrip,
} from '@/routes/trips';
import { index as inquiriesIndex } from '@/routes/trips/inquiries';
import { index as joinRequestsIndex } from '@/routes/trips/join-requests';
import type { TripExpenses } from '@/types/expenses';
import type { TripHotels } from '@/types/hotel';
import type { TripTrainTimings } from '@/types/train';
import type { TripAirports, TripPublicTransport } from '@/types/transport';
import { locationHasCoordinates, locationRouteLabel } from '@/types/trip';
import type {
    RagCoverage,
    Trip,
    PackingItem,
    TripCollaborator,
} from '@/types/trip';
import type { TripWeather } from '@/types/weather';

const props = defineProps<{
    trip: Trip;
    aiConfigured: boolean;
    ragCoverage: RagCoverage;
    // Deferred props: undefined until they finish loading in the background,
    // then null (unavailable) or the real payload.
    weather?: TripWeather | null;
    trainTimings?: TripTrainTimings | null;
    hotels?: TripHotels | null;
    airports?: TripAirports | null;
    publicTransport?: TripPublicTransport | null;
    expenses?: TripExpenses | null;
    /** Null for admins looking at someone else's trip. */
    packing: PackingItem[] | null;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Trips', href: tripsIndex() }],
    },
});

const canEdit = computed(
    () =>
        !props.trip.is_closed &&
        (props.trip.is_owner || props.trip.collaborator_role === 'editor'),
);

const needsDestinationCoordinates = computed(
    () =>
        Boolean(props.trip.destination?.label) &&
        !locationHasCoordinates(props.trip.destination),
);

const page = usePage();

const appCurrency = computed(
    () => (page.props.currency as { code?: string } | undefined)?.code ?? 'INR',
);

const hasBudgetBreakdown = computed(() => {
    if ((props.trip.itinerary?.days?.length ?? 0) === 0) {
        return false;
    }

    const budget = normalizeBudgetBreakdown(
        props.trip.itinerary?.budget_breakdown as
            Record<string, unknown> | undefined,
        appCurrency.value,
    );

    return budget.hasLineItems || budget.estimatedTotal !== null;
});

const hasExtras = computed(
    () => Boolean(props.trip.notes) || hasBudgetBreakdown.value,
);

const showTrainTimings = computed(
    () =>
        props.trip.trip_scope === 'domestic' ||
        (props.trainTimings !== undefined && props.trainTimings != null),
);

/**
 * Only the owner sees the open trip summary, and only once the trip is
 * published; publishing itself is done from the edit page.
 */
const isPublishedOpenTrip = computed(
    () => props.trip.is_owner && props.trip.visibility === 'public',
);

const activeTab = ref('overview');

const packingChecklist = usePackingItems(props.trip.id, () => props.packing);

const detailTabs = computed<TripHubTab[]>(() => [
    { id: 'overview', label: 'Overview' },
    { id: 'itinerary', label: 'Itinerary' },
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
    ...(isPublishedOpenTrip.value
        ? [{ id: 'open-trip', label: 'Open trip' }]
        : []),
    ...(showTrainTimings.value
        ? [{ id: 'trains', label: 'Train timings' }]
        : []),
    ...(props.hotels !== null ? [{ id: 'hotels', label: 'Hotels' }] : []),
    ...(props.airports !== null ? [{ id: 'airports', label: 'Airports' }] : []),
    ...(props.publicTransport !== null
        ? [{ id: 'public-transport', label: 'Public transport' }]
        : []),
    ...(props.expenses !== null ? [{ id: 'expenses', label: 'Expenses' }] : []),
    ...(props.aiConfigured ? [{ id: 'assistant', label: 'AI assistant' }] : []),
    ...(hasExtras.value ? [{ id: 'notes', label: 'Notes & budget' }] : []),
]);

function toggleFavorite(): void {
    router.patch(
        `/trips/${props.trip.id}/favorite`,
        {},
        { preserveScroll: true },
    );
}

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

const bannerExpanded = ref(false);

const { waitingForCover } = useTripCoverAutoRefresh();
</script>

<template>
    <Head :title="trip.title" />

    <div class="flex flex-1 flex-col gap-8 p-4 md:p-6">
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
            :sync-cover-form="TripController.syncCover.form(trip.id)"
            :upload-cover-form="TripController.uploadCover.form(trip.id)"
            :can-edit="canEdit"
            class="-mx-4 md:-mx-6"
        />

        <div
            v-else
            class="relative -mx-4 -mt-4 overflow-hidden rounded-b-2xl shadow-lg md:-mx-6 md:-mt-6"
            :class="bannerExpanded ? 'bg-muted/30' : ''"
        >
            <div
                :class="
                    cn(
                        'w-full overflow-hidden',
                        bannerExpanded
                            ? 'aspect-[21/9] min-h-[13rem] sm:min-h-[16rem] lg:min-h-[20rem]'
                            : 'h-40 md:h-52',
                    )
                "
            >
                <img
                    :key="`${trip.cover_image_version}-${trip.cover_image_url}`"
                    :src="trip.cover_image_url"
                    :alt="`${trip.title} destination banner`"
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
            <div class="absolute top-4 right-4 z-10 flex items-center gap-2">
                <TripCoverRegenerateButton
                    v-if="canEdit"
                    :form-binding="TripController.syncCover.form(trip.id)"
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
                    :form-binding="TripController.uploadCover.form(trip.id)"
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
            <div
                class="pointer-events-none absolute inset-0 bg-gradient-to-t from-background/90 via-background/20 to-transparent"
            />
            <div class="absolute inset-x-0 bottom-0 p-4 md:p-6">
                <div class="flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <h1
                            class="text-2xl font-bold tracking-tight text-foreground md:text-3xl"
                        >
                            {{ trip.title }}
                        </h1>
                        <p class="mt-1 text-sm text-muted-foreground">
                            {{
                                locationRouteLabel(
                                    trip.origin,
                                    trip.destination,
                                )
                            }}
                        </p>
                        <p
                            v-if="trip.cover_image_source_label"
                            class="mt-1 text-xs text-muted-foreground"
                        >
                            Photo: {{ trip.cover_image_source_label }}
                        </p>
                    </div>
                    <Button
                        variant="outline"
                        as-child
                        class="shrink-0 border-border/60 bg-background/85 shadow-sm backdrop-blur-sm"
                    >
                        <Link :href="tripsIndex()">
                            <ArrowLeft class="mr-2 size-4" />
                            Back to trips
                        </Link>
                    </Button>
                </div>
            </div>
        </div>

        <PageHeader
            v-if="!trip.cover_image_url"
            :title="trip.title"
            :description="locationRouteLabel(trip.origin, trip.destination)"
        >
            <template #actions>
                <div class="flex flex-wrap items-center gap-2 sm:justify-end">
                    <Button variant="outline" as-child>
                        <Link :href="tripsIndex()">
                            <ArrowLeft class="mr-2 size-4" />
                            Back to trips
                        </Link>
                    </Button>
                    <Button
                        v-if="canEdit"
                        variant="outline"
                        size="icon"
                        :title="
                            trip.is_favorite
                                ? 'Remove from favorites'
                                : 'Add to favorites'
                        "
                        :class="tripActionColors.favorite"
                        @click="toggleFavorite"
                    >
                        <Heart
                            class="size-4"
                            :class="trip.is_favorite ? 'fill-current' : ''"
                        />
                    </Button>
                    <Button
                        v-if="canEdit"
                        variant="outline"
                        as-child
                        :class="tripActionColors.edit"
                    >
                        <Link :href="edit(trip.id)">
                            <Pencil class="mr-2 size-4" />
                            Edit
                        </Link>
                    </Button>
                    <Button
                        v-if="trip.is_owner && !trip.is_closed"
                        variant="outline"
                        :class="tripActionColors.share"
                        @click="shareDialogOpen = true"
                    >
                        <UserPlus class="mr-2 size-4" />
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
                    />
                    <TripDownloadMenu
                        :trip-id="trip.id"
                        :button-class="tripActionColors.download"
                    />
                    <TripCloseButton
                        v-if="trip.is_owner && !trip.is_closed"
                        :trip="trip"
                    />
                    <TripReopenButton
                        v-if="trip.is_owner && trip.is_closed"
                        :trip-id="trip.id"
                        :button-class="tripActionColors.reopen"
                        variant="outline"
                    />
                    <Dialog v-if="trip.is_owner">
                        <DialogTrigger as-child>
                            <Button variant="destructive">
                                <Trash2 class="mr-2 size-4" />
                                Delete
                            </Button>
                        </DialogTrigger>
                        <DialogContent>
                            <DialogHeader>
                                <DialogTitle>Delete this trip?</DialogTitle>
                                <DialogDescription>
                                    This will permanently remove "{{
                                        trip.title
                                    }}" and its itinerary. This action cannot be
                                    undone.
                                </DialogDescription>
                            </DialogHeader>
                            <DialogFooter>
                                <DialogClose as-child>
                                    <Button variant="outline">Cancel</Button>
                                </DialogClose>
                                <Form
                                    v-bind="
                                        TripController.destroy.form(trip.id)
                                    "
                                    v-slot="{ processing }"
                                >
                                    <FormSavingOverlay
                                        :show="processing"
                                        message="Deleting trip..."
                                    />
                                    <Button
                                        type="submit"
                                        variant="destructive"
                                        :disabled="processing"
                                    >
                                        Delete trip
                                    </Button>
                                </Form>
                            </DialogFooter>
                        </DialogContent>
                    </Dialog>
                </div>
            </template>
        </PageHeader>

        <div
            v-if="trip.cover_image_url"
            class="flex flex-wrap items-center justify-end gap-2"
        >
            <TripCoverRegenerateButton
                v-if="canEdit"
                :form-binding="TripController.syncCover.form(trip.id)"
                :has-cover="true"
                :exhausted="Boolean(trip.cover_image_exhausted)"
                :class="tripActionColors.anotherPhoto"
            />
            <TripCoverUploadButton
                v-if="canEdit"
                :form-binding="TripController.uploadCover.form(trip.id)"
                :class="tripActionColors.uploadPhoto"
            />
            <Button
                v-if="canEdit"
                variant="outline"
                size="icon"
                :title="
                    trip.is_favorite
                        ? 'Remove from favorites'
                        : 'Add to favorites'
                "
                :class="tripActionColors.favorite"
                @click="toggleFavorite"
            >
                <Heart
                    class="size-4"
                    :class="trip.is_favorite ? 'fill-current' : ''"
                />
            </Button>
            <Button
                v-if="canEdit"
                variant="outline"
                as-child
                :class="tripActionColors.edit"
            >
                <Link :href="edit(trip.id)">
                    <Pencil class="mr-2 size-4" />
                    Edit
                </Link>
            </Button>
            <Button
                v-if="trip.is_owner && !trip.is_closed"
                variant="outline"
                :class="tripActionColors.share"
                @click="shareDialogOpen = true"
            >
                <UserPlus class="mr-2 size-4" />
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
            />
            <TripDownloadMenu
                :trip-id="trip.id"
                :button-class="tripActionColors.download"
            />
            <TripCloseButton
                v-if="trip.is_owner && !trip.is_closed"
                :trip="trip"
            />
            <TripReopenButton
                v-if="trip.is_owner && trip.is_closed"
                :trip-id="trip.id"
                :button-class="tripActionColors.reopen"
                variant="outline"
            />
            <Dialog v-if="trip.is_owner">
                <DialogTrigger as-child>
                    <Button variant="destructive">
                        <Trash2 class="mr-2 size-4" />
                        Delete
                    </Button>
                </DialogTrigger>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Delete this trip?</DialogTitle>
                        <DialogDescription>
                            This will permanently remove "{{ trip.title }}" and
                            its itinerary. This action cannot be undone.
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <DialogClose as-child>
                            <Button variant="outline">Cancel</Button>
                        </DialogClose>
                        <Form
                            v-bind="TripController.destroy.form(trip.id)"
                            v-slot="{ processing }"
                        >
                            <FormSavingOverlay
                                :show="processing"
                                message="Deleting trip..."
                            />
                            <Button
                                type="submit"
                                variant="destructive"
                                :disabled="processing"
                            >
                                Delete trip
                            </Button>
                        </Form>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </div>

        <TripBadges :trip="trip" />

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

                <p class="border-t pt-4 text-sm font-medium">Invite by email</p>

                <form class="space-y-4" @submit.prevent="addCollaborator">
                    <div class="flex items-end gap-2">
                        <div class="flex-1 space-y-1.5">
                            <Label for="collaborator-email">Email</Label>
                            <Input
                                id="collaborator-email"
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
                        <div class="flex rounded-md border border-input p-0.5">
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
                                {{ collaborator.name ?? collaborator.email }}
                                <TripBadge
                                    v-if="collaborator.status === 'pending'"
                                    tone="amber"
                                    size="sm"
                                    dot
                                >
                                    Pending
                                </TripBadge>
                            </p>
                            <p class="truncate text-xs text-muted-foreground">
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

        <LocationCoordinatesAlert
            v-if="canEdit && needsDestinationCoordinates"
            :edit-url="edit.url(trip.id)"
        />

        <TripHubTabs v-model:active="activeTab" :tabs="detailTabs" />

        <div v-if="activeTab === 'overview'" class="trip-hub-panel space-y-6">
            <TripHubPanelHeader tab-id="overview" title="Overview" />

            <div class="grid gap-6 xl:grid-cols-5">
                <div class="space-y-4 xl:col-span-2">
                    <h2 class="section-heading">At a glance</h2>
                    <TripHubAtAGlance
                        :trip="trip"
                        :train-timings="trainTimings"
                    />
                    <TripHubUsefulLinks :trip="trip" />
                </div>

                <div class="space-y-4 xl:col-span-3">
                    <h2 class="section-heading">Route</h2>
                    <TripHubRouteOverview :trip="trip" />
                </div>
            </div>
        </div>

        <div v-if="activeTab === 'weather'" class="trip-hub-panel space-y-6">
            <TripHubPanelHeader tab-id="weather" title="Weather" />

            <Card v-if="weather === undefined" class="card-vibrant">
                <div
                    class="h-1.5 bg-gradient-to-r from-sky-400 via-cyan-500 to-indigo-500"
                />
                <CardHeader>
                    <Skeleton class="h-5 w-32" />
                </CardHeader>
                <CardContent class="space-y-3">
                    <Skeleton class="h-4 w-3/4" />
                    <Skeleton class="h-24 w-full" />
                    <Skeleton class="h-4 w-1/2" />
                </CardContent>
            </Card>
            <TripWeatherCard v-else :weather="weather" />
        </div>

        <div v-if="activeTab === 'itinerary'" class="trip-hub-panel space-y-6">
            <TripHubPanelHeader tab-id="itinerary" title="Itinerary" />

            <TripHubItinerarySection
                :trip="trip"
                :ai-configured="aiConfigured"
                :can-edit="canEdit"
            />
        </div>

        <div
            v-if="activeTab === 'open-trip' && isPublishedOpenTrip"
            class="trip-hub-panel space-y-6"
        >
            <TripHubPanelHeader tab-id="open-trip" title="Open trip" />

            <TripHubOpenTripSection :trip="trip" />
        </div>

        <div v-if="activeTab === 'assistant'" class="trip-hub-panel space-y-6">
            <TripHubPanelHeader tab-id="assistant" title="AI assistant" />

            <TripChatPanel
                v-if="aiConfigured"
                :trip="trip"
                :ai-configured="aiConfigured"
                :rag-coverage="ragCoverage"
                :can-edit="canEdit"
            />
        </div>

        <div v-if="activeTab === 'trains'" class="trip-hub-panel space-y-6">
            <TripHubPanelHeader tab-id="trains" title="Train timings" />

            <section
                v-if="
                    trip.trip_scope === 'domestic' ||
                    (trainTimings !== undefined && trainTimings != null)
                "
                class="space-y-4"
            >
                <Card v-if="trainTimings === undefined" class="card-vibrant">
                    <div
                        class="h-1.5 bg-gradient-to-r from-orange-400 via-amber-500 to-rose-500"
                    />
                    <CardHeader>
                        <Skeleton class="h-5 w-40" />
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <Skeleton class="h-9 w-full" />
                        <Skeleton class="h-32 w-full" />
                    </CardContent>
                </Card>
                <TripHubTrainTimings
                    v-else
                    :trip-id="trip.id"
                    :train-timings="trainTimings"
                />
            </section>
        </div>

        <div v-if="activeTab === 'hotels'" class="trip-hub-panel space-y-6">
            <TripHubPanelHeader tab-id="hotels" title="Hotels" />

            <TripHubHotels
                v-if="hotels !== null"
                :trip-id="trip.id"
                :hotels="hotels"
            />
        </div>

        <div v-if="activeTab === 'airports'" class="trip-hub-panel space-y-6">
            <TripHubPanelHeader tab-id="airports" title="Airports" />

            <TripHubAirports
                v-if="airports !== null"
                :trip-id="trip.id"
                :airports="airports"
            />
        </div>

        <div
            v-if="activeTab === 'public-transport'"
            class="trip-hub-panel space-y-6"
        >
            <TripHubPanelHeader
                tab-id="public-transport"
                title="Public transport"
            />

            <TripHubPublicTransport
                v-if="publicTransport !== null"
                :trip-id="trip.id"
                :public-transport="publicTransport"
            />
        </div>

        <div v-if="activeTab === 'packing'" class="trip-hub-panel space-y-6">
            <TripHubPanelHeader tab-id="packing" title="Packing" />

            <TripHubPackingList
                v-if="packing !== null"
                :checklist="packingChecklist"
                :read-only="trip.is_closed"
            />
        </div>

        <div v-if="activeTab === 'expenses'" class="trip-hub-panel space-y-6">
            <TripHubPanelHeader tab-id="expenses" title="Expenses" />

            <TripHubExpenses
                v-if="expenses !== null"
                :trip-id="trip.id"
                :expenses="expenses"
            />
        </div>

        <div v-if="activeTab === 'notes'" class="trip-hub-panel space-y-6">
            <TripHubPanelHeader tab-id="notes" title="Notes &amp; budget" />

            <section v-if="hasExtras" class="space-y-4">
                <TripHubPracticalSection :trip="trip" />
            </section>
        </div>
    </div>
</template>
