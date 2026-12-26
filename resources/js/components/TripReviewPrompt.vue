<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Star } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { index as reviewsIndex } from '@/routes/trips/reviews';

defineProps<{ tripId: string }>();
</script>

<template>
    <div
        class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-amber-500/30 bg-amber-500/10 p-4"
    >
        <div class="flex min-w-0 items-start gap-2">
            <Star
                class="mt-0.5 size-4 shrink-0 fill-amber-500 text-amber-500"
            />
            <div>
                <p class="text-sm font-medium">How was this trip?</p>
                <p class="text-sm text-muted-foreground">
                    Rate the people you travelled with. It helps others decide
                    whom to travel with.
                </p>
            </div>
        </div>
        <Button size="sm" as-child>
            <Link :href="reviewsIndex(tripId)">Write or edit reviews</Link>
        </Button>
    </div>
</template>
