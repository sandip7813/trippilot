<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft, Star } from '@lucide/vue';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
import type { ReviewablePerson } from '@/components/TripReviewForm.vue';
import TripReviewForm from '@/components/TripReviewForm.vue';
import { Button } from '@/components/ui/button';
import { show as showTraveler } from '@/routes/travelers';
import { show as showTrip } from '@/routes/trips';

defineProps<{
    trip: { id: string; title: string; can_view: boolean };
    people: ReviewablePerson[];
}>();

const page = usePage();
</script>

<template>
    <Head :title="`Reviews — ${trip.title}`" />

    <div class="mx-auto flex w-full max-w-3xl flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            title="Rate your group"
            :description="`People you travelled with on ${trip.title}`"
            :icon="Star"
        >
            <template #actions>
                <Button variant="outline" as-child>
                    <Link :href="showTraveler(page.props.auth.user.id)">
                        See my reviews
                    </Link>
                </Button>
                <Button v-if="trip.can_view" variant="outline" as-child>
                    <Link :href="showTrip(trip.id)">
                        <ArrowLeft class="size-4" />
                        Back to trip
                    </Link>
                </Button>
            </template>
        </PageHeader>

        <p class="text-sm text-muted-foreground">
            Reviews show your full name on the other person's profile. They can
            post one public reply.
        </p>

        <EmptyState
            v-if="people.length === 0"
            :icon="Star"
            title="Nobody to review"
            description="The people on this trip no longer have an account."
        />
        <TripReviewForm
            v-for="person in people"
            :key="person.id"
            :trip-id="trip.id"
            :person="person"
        />
    </div>
</template>
