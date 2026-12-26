<script setup lang="ts">
import { Star } from '@lucide/vue';
import type { TravelerRating } from '@/types/review';

/** Compact "★ 4.5 (12)" for places that only mention a traveler. */
defineProps<{
    rating: TravelerRating | null;
}>();
</script>

<template>
    <span
        v-if="rating"
        class="inline-flex shrink-0 items-center gap-1"
        :title="`${rating.average} out of 5 from ${rating.count} review${rating.count === 1 ? '' : 's'}`"
    >
        <Star class="size-3.5 fill-amber-500 text-amber-500" />
        <span class="font-medium">{{ rating.average.toFixed(1) }}</span>
        <span class="opacity-80">({{ rating.count }})</span>
    </span>
</template>
