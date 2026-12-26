<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Calendar, Car, Compass, MapPin } from '@lucide/vue';
import { computed, defineAsyncComponent } from 'vue';
import PublicFooter from '@/components/PublicFooter.vue';
import PublicHeader from '@/components/PublicHeader.vue';
import PublicTripItinerary from '@/components/PublicTripItinerary.vue';
import TripHubRouteStopsList from '@/components/trip-hub/TripHubRouteStopsList.vue';
import TripCopyButton from '@/components/TripCopyButton.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { formatDisplayDateRange } from '@/lib/dates';
import { show as showOpenTrip } from '@/routes/open-trips';
import { copy as startCopy } from '@/routes/shared-trips';
import { store as storeCopy } from '@/routes/shared-trips/copy';
import {
    breakKindLabel,
    formatDrivingDistance,
    formatDrivingDuration,
} from '@/types/roadTrip';
import type {
    PublicItinerary,
    TripRouteMapPoint,
    TripRouteStop,
} from '@/types/trip';

const TripRouteMap = defineAsyncComponent({
    loader: () => import('@/components/trip-hub/TripRouteMap.vue'),
});

const props = defineProps<{
    token: string;
    trip: {
        title: string;
        type_label: string;
        travel_style_label: string | null;
        destination: { label: string } | null;
        start_date: string | null;
        end_date: string | null;
        cover_image_url: string | null;
        shared_by: string | null;
        route: {
            chain: string[];
            timeline: TripRouteStop[];
            map_points: TripRouteMapPoint[];
        };
        drive: { distance_km: number; duration_seconds: number } | null;
        stops: { label: string; kind: string | null }[];
        itinerary: PublicItinerary | null;
        /** Set when the trip is also published as an open trip. */
        open_trip_id: string | null;
    };
}>();

const page = usePage();
const wantsToCopy = page.url.includes('copy=1');
const hasDates = computed(
    () => props.trip.start_date !== null || props.trip.end_date !== null,
);
</script>

<template>
    <div class="flex min-h-screen flex-col bg-background">
        <PublicHeader container-class="max-w-4xl" />

        <main
            class="mx-auto w-full max-w-4xl flex-1 space-y-8 px-4 py-8 sm:px-6 sm:py-10"
        >
            <div
                class="relative overflow-hidden rounded-3xl shadow-lg shadow-teal-500/10"
            >
                <div
                    class="brand-gradient h-56 w-full bg-cover bg-center sm:h-72"
                    :style="
                        trip.cover_image_url
                            ? {
                                  backgroundImage: `url(${trip.cover_image_url})`,
                              }
                            : undefined
                    "
                />
                <div
                    class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/20 to-transparent"
                />
                <div class="absolute inset-x-0 bottom-0 p-5 sm:p-8">
                    <div class="flex flex-wrap gap-2">
                        <Badge
                            variant="outline"
                            class="border-0 bg-white text-slate-900"
                        >
                            {{ trip.type_label }}
                        </Badge>
                        <Badge
                            v-if="trip.travel_style_label"
                            variant="outline"
                            class="border border-white/30 bg-white/10 text-white backdrop-blur-md"
                        >
                            {{ trip.travel_style_label }}
                        </Badge>
                    </div>
                    <h1
                        class="mt-2 text-2xl font-bold tracking-tight break-words text-white drop-shadow-sm sm:text-4xl"
                    >
                        {{ trip.title }}
                    </h1>
                    <p v-if="trip.shared_by" class="mt-2 text-sm text-white/90">
                        Shared by {{ trip.shared_by }}
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap gap-x-6 gap-y-2 text-sm font-medium">
                <span v-if="trip.destination" class="flex items-center gap-2">
                    <MapPin class="size-4 shrink-0 text-primary" />
                    {{ trip.destination.label }}
                </span>
                <span v-if="hasDates" class="flex items-center gap-2">
                    <Calendar class="size-4 shrink-0 text-primary" />
                    {{ formatDisplayDateRange(trip.start_date, trip.end_date) }}
                </span>
                <span v-if="trip.drive" class="flex items-center gap-2">
                    <Car class="size-4 shrink-0 text-primary" />
                    {{ formatDrivingDistance(trip.drive.distance_km) }},
                    {{ formatDrivingDuration(trip.drive.duration_seconds) }}
                    driving
                </span>
                <TripCopyButton
                    :action="storeCopy(token)"
                    :guest-href="startCopy(token).url"
                    :title="trip.title"
                    :start-date="trip.start_date"
                    :open-initially="wantsToCopy"
                    size="sm"
                    button-class="sm:ml-auto"
                />
            </div>

            <Card v-if="trip.open_trip_id" class="card-vibrant overflow-hidden">
                <CardContent
                    class="flex flex-wrap items-center justify-between gap-3 py-4"
                >
                    <p class="text-sm">
                        This is an open trip. See the group details and how to
                        join.
                    </p>
                    <Button as-child>
                        <Link :href="showOpenTrip(trip.open_trip_id)">
                            View open trip
                        </Link>
                    </Button>
                </CardContent>
            </Card>

            <section
                v-if="
                    trip.route.timeline.length >= 2 ||
                    trip.route.map_points.length > 0
                "
                class="space-y-4"
            >
                <h2 class="flex items-center gap-2 text-lg font-bold">
                    <Compass class="size-5 text-primary" />
                    Route
                </h2>
                <Card
                    v-if="trip.route.timeline.length >= 2"
                    class="card-vibrant overflow-hidden"
                >
                    <CardContent class="py-4">
                        <TripHubRouteStopsList :stops="trip.route.timeline" />
                    </CardContent>
                </Card>
                <!-- `isolate` keeps the map's own layers under the sticky header. -->
                <div
                    v-if="trip.route.map_points.length > 0"
                    class="isolate aspect-[4/3] w-full overflow-hidden rounded-2xl border border-border/70 sm:aspect-[16/9]"
                >
                    <TripRouteMap :points="trip.route.map_points" compact />
                </div>
            </section>

            <section v-if="trip.stops.length > 0" class="space-y-4">
                <h2 class="text-lg font-bold">Planned stops</h2>
                <ol class="divide-y rounded-2xl border bg-card/70">
                    <li
                        v-for="(stop, index) in trip.stops"
                        :key="index"
                        class="flex items-center justify-between gap-3 px-4 py-3 text-sm"
                    >
                        <span class="min-w-0 font-medium">{{
                            stop.label
                        }}</span>
                        <Badge v-if="stop.kind" variant="secondary">
                            {{ breakKindLabel(stop.kind) }}
                        </Badge>
                    </li>
                </ol>
            </section>

            <section v-if="trip.itinerary" class="space-y-4">
                <h2 class="text-lg font-bold">Itinerary</h2>
                <PublicTripItinerary :itinerary="trip.itinerary" />
            </section>

            <div
                class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border bg-card/70 p-5"
            >
                <div>
                    <p class="font-semibold">Like this plan?</p>
                    <p class="text-sm text-muted-foreground">
                        Copy it to your account, pick your dates and change
                        anything you want.
                    </p>
                </div>
                <TripCopyButton
                    :action="storeCopy(token)"
                    :guest-href="startCopy(token).url"
                    :title="trip.title"
                    :start-date="trip.start_date"
                />
            </div>
        </main>

        <PublicFooter container-class="max-w-4xl" />
    </div>
</template>
