<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { CalendarDays, Compass, Lock, Pencil, Star, Users } from '@lucide/vue';
import EmptyState from '@/components/EmptyState.vue';
import HomeOpenTripCard from '@/components/home/HomeOpenTripCard.vue';
import PublicFooter from '@/components/PublicFooter.vue';
import PublicHeader from '@/components/PublicHeader.vue';
import StarRating from '@/components/StarRating.vue';
import TravelerReviewCard from '@/components/TravelerReviewCard.vue';
import TripPager from '@/components/TripPager.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Toaster } from '@/components/ui/sonner';
import UserAvatar from '@/components/UserAvatar.vue';
import { parseIsoDate, monthLabel } from '@/lib/dates';
import { edit as editProfile } from '@/routes/profile';
import type { Paginated } from '@/types/admin';
import type { HomeOpenTrip } from '@/types/home';
import type { TravelerRating, TravelerReview } from '@/types/review';

const { traveler } = defineProps<{
    traveler: {
        id: number;
        name: string;
        avatar: string | null;
        bio: string | null;
        member_since: string | null;
        trips_organized: number;
        trips_joined: number;
        organizer_rating: TravelerRating | null;
        member_rating: TravelerRating | null;
    };
    upcomingTrips: HomeOpenTrip[];
    reviews: Paginated<TravelerReview>;
    isOwnProfile: boolean;
    isPublicProfile: boolean;
}>();

const joined = traveler.member_since
    ? parseIsoDate(traveler.member_since)
    : null;
</script>

<template>
    <div class="flex min-h-screen flex-col bg-background">
        <PublicHeader container-class="max-w-5xl" />

        <main
            class="mx-auto w-full max-w-5xl flex-1 space-y-8 px-4 py-8 sm:px-6 sm:py-10"
        >
            <div
                v-if="isOwnProfile"
                class="flex flex-wrap items-center justify-between gap-3 rounded-lg border bg-muted/30 p-4 text-sm"
            >
                <p class="flex items-start gap-2 text-muted-foreground">
                    <component
                        :is="isPublicProfile ? Users : Lock"
                        class="mt-0.5 size-4 shrink-0"
                    />
                    {{
                        isPublicProfile
                            ? 'This is your profile. Anyone can see it because you have a published open trip.'
                            : 'This is your profile. Only organizers of trips you joined or asked to join can see it.'
                    }}
                </p>
                <Button variant="outline" size="sm" as-child>
                    <Link :href="editProfile()">
                        <Pencil class="size-4" />
                        Edit profile
                    </Link>
                </Button>
            </div>

            <Card class="card-vibrant overflow-hidden !pt-0">
                <div class="brand-gradient h-20" />
                <CardContent class="-mt-16 space-y-4">
                    <UserAvatar
                        :src="traveler.avatar"
                        :name="traveler.name"
                        class="size-24 ring-4 ring-background"
                    />
                    <div class="space-y-2">
                        <h1
                            class="text-2xl font-bold tracking-tight break-words"
                        >
                            {{ traveler.name }}
                        </h1>
                        <div
                            class="flex flex-wrap gap-x-5 gap-y-1.5 text-sm text-muted-foreground"
                        >
                            <span
                                v-if="joined"
                                class="flex items-center gap-1.5"
                            >
                                <CalendarDays class="size-4" />
                                Member since
                                {{ monthLabel(joined.year, joined.month) }}
                            </span>
                            <span class="flex items-center gap-1.5">
                                <Compass class="size-4" />
                                {{ traveler.trips_organized }} trip{{
                                    traveler.trips_organized === 1 ? '' : 's'
                                }}
                                organized
                            </span>
                            <span class="flex items-center gap-1.5">
                                <Users class="size-4" />
                                {{ traveler.trips_joined }} trip{{
                                    traveler.trips_joined === 1 ? '' : 's'
                                }}
                                joined
                            </span>
                        </div>
                    </div>
                    <p
                        v-if="traveler.bio"
                        class="max-w-2xl text-sm leading-relaxed break-words whitespace-pre-line"
                    >
                        {{ traveler.bio }}
                    </p>

                    <div
                        v-if="
                            traveler.organizer_rating || traveler.member_rating
                        "
                        class="grid gap-3 sm:grid-cols-2"
                    >
                        <template
                            v-for="item in [
                                {
                                    label: 'As organizer',
                                    rating: traveler.organizer_rating,
                                },
                                {
                                    label: 'As travel companion',
                                    rating: traveler.member_rating,
                                },
                            ]"
                            :key="item.label"
                        >
                            <div
                                v-if="item.rating"
                                class="rounded-xl border bg-background/60 p-4"
                            >
                                <p class="text-xs text-muted-foreground">
                                    {{ item.label }}
                                </p>
                                <div class="mt-1 flex items-center gap-2">
                                    <span class="text-2xl font-bold">
                                        {{ item.rating.average.toFixed(1) }}
                                    </span>
                                    <StarRating :rating="item.rating.average" />
                                    <span class="text-sm text-muted-foreground">
                                        {{ item.rating.count }} review{{
                                            item.rating.count === 1 ? '' : 's'
                                        }}
                                    </span>
                                </div>
                            </div>
                        </template>
                    </div>
                </CardContent>
            </Card>

            <section v-if="upcomingTrips.length > 0" class="space-y-4">
                <h2 class="text-lg font-semibold">Upcoming open trips</h2>
                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <HomeOpenTripCard
                        v-for="(trip, index) in upcomingTrips"
                        :key="trip.id"
                        :trip="trip"
                        :index="index"
                    />
                </div>
            </section>

            <section id="reviews" class="space-y-4">
                <h2 class="text-lg font-semibold">
                    Reviews
                    <span class="text-muted-foreground"
                        >({{ reviews.total }})</span
                    >
                </h2>
                <EmptyState
                    v-if="reviews.data.length === 0"
                    :icon="Star"
                    title="No reviews yet"
                    description="Reviews appear here after a group trip ends."
                />
                <TravelerReviewCard
                    v-for="review in reviews.data"
                    :key="review.id"
                    :review="review"
                    :traveler-name="traveler.name"
                />
                <TripPager :paginated="reviews" :only="['reviews']" />
            </section>
        </main>

        <PublicFooter container-class="max-w-5xl" />
        <Toaster />
    </div>
</template>
