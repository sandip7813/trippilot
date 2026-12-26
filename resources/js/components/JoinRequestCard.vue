<script setup lang="ts">
import { Form, Link } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import TravelerRatingBadge from '@/components/TravelerRatingBadge.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Spinner } from '@/components/ui/spinner';
import UserAvatar from '@/components/UserAvatar.vue';
import { show as showTraveler } from '@/routes/travelers';
import { accept, decline } from '@/routes/trips/join-requests';
import type { TravelerRating } from '@/types/review';

export type JoinRequestRow = {
    id: string;
    status: string;
    status_label: string;
    travelers_count: number;
    phone: string | null;
    message: string | null;
    requester_name: string;
    requester_avatar: string | null;
    requester_rating: TravelerRating | null;
    requester_profile_id: number | null;
    created_at: string | null;
};

defineProps<{
    tripId: string;
    request: JoinRequestRow;
    isFull: boolean;
}>();

const badgeVariant = (status: string) => {
    if (status === 'accepted') {
        return 'default';
    }

    if (status === 'declined' || status === 'withdrawn') {
        return 'outline';
    }

    return 'secondary';
};
</script>

<template>
    <Card class="card-vibrant overflow-hidden !pt-0">
        <div class="brand-gradient h-1" />
        <CardContent class="space-y-3 pt-2">
            <div class="flex items-center justify-between">
                <div class="flex min-w-0 items-center gap-3">
                    <UserAvatar
                        :src="request.requester_avatar"
                        :name="request.requester_name"
                        class="size-10"
                    />
                    <div class="min-w-0">
                        <h2 class="truncate font-semibold">
                            <Link
                                v-if="request.requester_profile_id"
                                :href="
                                    showTraveler(request.requester_profile_id)
                                "
                                class="underline-offset-2 hover:underline"
                                >{{ request.requester_name }}</Link
                            >
                            <template v-else>{{
                                request.requester_name
                            }}</template>
                        </h2>
                        <p class="text-xs text-muted-foreground">
                            <TravelerRatingBadge
                                v-if="request.requester_rating"
                                :rating="request.requester_rating"
                            />
                            <template v-else>No reviews yet</template>
                        </p>
                    </div>
                </div>
                <Badge :variant="badgeVariant(request.status)">{{
                    request.status_label
                }}</Badge>
            </div>
            <p class="text-sm text-muted-foreground">
                {{ request.travelers_count }} traveler(s)
                <span v-if="request.phone"> · {{ request.phone }}</span>
            </p>
            <p v-if="request.message" class="text-sm">
                {{ request.message }}
            </p>

            <p
                v-if="request.status === 'pending' && isFull"
                class="text-sm text-amber-700 dark:text-amber-300"
            >
                This trip is full. Remove a member or raise the group size to
                accept.
            </p>

            <div
                v-if="request.status === 'pending'"
                class="flex flex-wrap gap-2"
            >
                <Form
                    v-bind="accept.form([tripId, request.id])"
                    v-slot="{ errors, processing }"
                    :options="{ preserveScroll: true }"
                >
                    <Button
                        type="submit"
                        size="sm"
                        :disabled="processing || isFull"
                    >
                        <Spinner v-if="processing" class="mr-2" />
                        Accept
                    </Button>
                    <InputError :message="errors.join" class="mt-2" />
                </Form>
                <Form
                    v-bind="decline.form([tripId, request.id])"
                    v-slot="{ errors, processing }"
                    :options="{ preserveScroll: true }"
                >
                    <Button
                        type="submit"
                        size="sm"
                        variant="outline"
                        :disabled="processing"
                    >
                        <Spinner v-if="processing" class="mr-2" />
                        Decline
                    </Button>
                    <InputError :message="errors.join" class="mt-2" />
                </Form>
            </div>
        </CardContent>
    </Card>
</template>
