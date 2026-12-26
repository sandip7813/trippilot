<script setup lang="ts">
import { Star } from '@lucide/vue';
import { computed } from 'vue';

/** Read-only stars for one review's rating, or for an average. */
const props = defineProps<{
    rating: number;
}>();

const filledPercent = computed(
    () => `${Math.min(100, Math.max(0, (props.rating / 5) * 100))}%`,
);
</script>

<template>
    <span
        role="img"
        :aria-label="`${rating} out of 5 stars`"
        class="relative inline-flex shrink-0"
    >
        <span class="flex text-muted-foreground/35">
            <Star v-for="star in 5" :key="star" class="size-4 shrink-0" />
        </span>
        <span
            class="absolute inset-y-0 left-0 flex overflow-hidden text-amber-500"
            :style="{ width: filledPercent }"
        >
            <Star
                v-for="star in 5"
                :key="star"
                class="size-4 shrink-0 fill-current"
            />
        </span>
    </span>
</template>
