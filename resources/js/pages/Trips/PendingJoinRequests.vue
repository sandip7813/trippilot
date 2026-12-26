<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { UserPlus } from '@lucide/vue';
import EmptyState from '@/components/EmptyState.vue';
import JoinRequestCard from '@/components/JoinRequestCard.vue';
import type { JoinRequestRow } from '@/components/JoinRequestCard.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatDisplayDateRange } from '@/lib/dates';
import { index as joinRequestsIndex } from '@/routes/join-requests';
import { show as showTrip } from '@/routes/trips';
import { index as tripJoinRequestsIndex } from '@/routes/trips/join-requests';

defineProps<{
    groups: {
        trip: {
            id: string;
            title: string;
            start_date: string | null;
            end_date: string | null;
            max_group_size: number | null;
            seats_left: number | null;
        };
        requests: JoinRequestRow[];
    }[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Join requests', href: joinRequestsIndex() }],
    },
});
</script>

<template>
    <Head title="Join requests" />

    <div class="mx-auto flex w-full max-w-3xl flex-1 flex-col gap-8 p-4 md:p-6">
        <PageHeader
            title="Join requests"
            description="Travelers waiting for your answer, across all your trips"
            :icon="UserPlus"
        />

        <EmptyState
            v-if="groups.length === 0"
            :icon="UserPlus"
            title="Nobody is waiting"
            description="When someone asks to join one of your open trips, you can answer here."
        />

        <section
            v-for="{ trip, requests } in groups"
            :key="trip.id"
            class="space-y-4"
        >
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div class="min-w-0">
                    <h2
                        class="flex flex-wrap items-center gap-2 text-lg font-semibold"
                    >
                        <Link
                            :href="showTrip(trip.id)"
                            class="underline-offset-2 hover:underline"
                            >{{ trip.title }}</Link
                        >
                        <Badge variant="secondary">
                            {{ requests.length }} waiting
                        </Badge>
                    </h2>
                    <p class="text-sm text-muted-foreground">
                        {{
                            formatDisplayDateRange(
                                trip.start_date,
                                trip.end_date,
                            )
                        }}
                        <template v-if="trip.max_group_size">
                            · {{ trip.seats_left }} of
                            {{ trip.max_group_size }} seats left
                        </template>
                    </p>
                </div>
                <Button variant="ghost" size="sm" as-child>
                    <Link :href="tripJoinRequestsIndex(trip.id)">
                        See answered requests
                    </Link>
                </Button>
            </div>
            <JoinRequestCard
                v-for="request in requests"
                :key="request.id"
                :trip-id="trip.id"
                :request="request"
                :is-full="trip.seats_left === 0"
            />
        </section>
    </div>
</template>
