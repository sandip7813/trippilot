<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, UserPlus } from '@lucide/vue';
import EmptyState from '@/components/EmptyState.vue';
import JoinRequestCard from '@/components/JoinRequestCard.vue';
import type { JoinRequestRow } from '@/components/JoinRequestCard.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { show as showTrip } from '@/routes/trips';

const { trip, requests } = defineProps<{
    trip: {
        id: string;
        title: string;
        max_group_size: number | null;
        seats_left: number | null;
    };
    requests: JoinRequestRow[];
}>();
</script>

<template>
    <Head :title="`Join requests — ${trip.title}`" />

    <div class="mx-auto flex w-full max-w-3xl flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            title="Join requests"
            :description="`People asking to join ${trip.title}`"
        >
            <template #actions>
                <Button variant="outline" as-child>
                    <Link :href="showTrip(trip.id)">
                        <ArrowLeft class="mr-2 size-4" />
                        Back to trip
                    </Link>
                </Button>
            </template>
        </PageHeader>

        <p v-if="trip.max_group_size" class="text-sm text-muted-foreground">
            {{ trip.seats_left }} of {{ trip.max_group_size }} seats left.
        </p>

        <EmptyState
            v-if="requests.length === 0"
            :icon="UserPlus"
            title="No join requests yet"
            description="Requests from travelers who want to join this trip show up here."
        />

        <JoinRequestCard
            v-for="request in requests"
            :key="request.id"
            :trip-id="trip.id"
            :request="request"
            :is-full="trip.seats_left === 0"
        />
    </div>
</template>
