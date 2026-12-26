<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronRight, UserPlus } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { formatDisplayDate } from '@/lib/dates';
import { index as joinRequestsIndex } from '@/routes/join-requests';
import { index as tripJoinRequestsIndex } from '@/routes/trips/join-requests';

export type JoinRequestTrip = {
    id: string;
    title: string;
    start_date: string | null;
    count: number;
    names: string[];
};

const props = defineProps<{ trips: JoinRequestTrip[] }>();

const MAX_TRIPS = 4;

const total = computed(() =>
    props.trips.reduce((sum, trip) => sum + trip.count, 0),
);
const shownTrips = computed(() => props.trips.slice(0, MAX_TRIPS));

function whoIsWaiting(trip: JoinRequestTrip): string {
    const others = trip.count - trip.names.length;

    return others > 0
        ? `${trip.names.join(', ')} and ${others} more`
        : trip.names.join(' and ');
}
</script>

<template>
    <section
        aria-labelledby="join-requests-title"
        class="rounded-2xl border border-rose-500/30 bg-rose-500/5 p-5 shadow-sm dark:bg-rose-500/10"
    >
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex min-w-0 items-center gap-3">
                <span
                    class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-rose-500 text-white"
                >
                    <UserPlus class="size-5" />
                </span>
                <div>
                    <h2 id="join-requests-title" class="font-semibold">
                        {{ total }} join request{{ total === 1 ? '' : 's' }}
                        waiting for your answer
                    </h2>
                    <p class="text-sm text-muted-foreground">
                        Travelers can't join until you accept them.
                    </p>
                </div>
            </div>
            <Button size="sm" as-child>
                <Link :href="joinRequestsIndex()">
                    {{ total === 1 ? 'Answer request' : 'Answer all' }}
                </Link>
            </Button>
        </div>

        <ul class="mt-4 grid gap-2 md:grid-cols-2">
            <li v-for="trip in shownTrips" :key="trip.id">
                <Link
                    :href="tripJoinRequestsIndex(trip.id)"
                    class="flex items-center gap-3 rounded-xl border bg-card px-4 py-3 transition-colors hover:border-rose-500/40"
                >
                    <span
                        class="flex h-6 min-w-6 shrink-0 items-center justify-center rounded-full bg-rose-500 px-1.5 text-xs font-semibold text-white tabular-nums"
                    >
                        {{ trip.count }}
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-medium">
                            {{ trip.title }}
                        </span>
                        <span
                            class="block truncate text-xs text-muted-foreground"
                        >
                            {{ whoIsWaiting(trip) }}
                            <template v-if="trip.start_date">
                                · starts
                                {{ formatDisplayDate(trip.start_date) }}
                            </template>
                        </span>
                    </span>
                    <ChevronRight
                        class="size-4 shrink-0 text-muted-foreground"
                    />
                </Link>
            </li>
        </ul>
        <p
            v-if="trips.length > shownTrips.length"
            class="mt-3 text-sm text-muted-foreground"
        >
            And {{ trips.length - shownTrips.length }} more
            {{ trips.length - shownTrips.length === 1 ? 'trip' : 'trips' }} with
            requests.
        </p>
    </section>
</template>
