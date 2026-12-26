<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';
import { formatDisplayDate } from '@/lib/dates';
import type { PublicItinerary } from '@/types/trip';

/** Read-only day-by-day plan for the guest-reachable trip pages. */
defineProps<{ itinerary: PublicItinerary }>();
</script>

<template>
    <div class="space-y-4">
        <p
            v-if="itinerary.summary"
            class="text-sm leading-relaxed text-muted-foreground"
        >
            {{ itinerary.summary }}
        </p>

        <div class="space-y-4">
            <Card
                v-for="day in itinerary.days"
                :key="day.day"
                class="card-vibrant gap-0 overflow-hidden pt-0"
            >
                <div class="brand-gradient h-1.5" />
                <CardContent class="pt-4">
                    <div class="flex items-center gap-2">
                        <Badge variant="secondary">Day {{ day.day }}</Badge>
                        <span v-if="day.title" class="text-sm font-semibold">
                            {{ day.title }}
                        </span>
                        <span
                            v-if="day.date"
                            class="text-xs text-muted-foreground"
                        >
                            {{ formatDisplayDate(day.date) }}
                        </span>
                    </div>
                    <ul v-if="day.activities?.length" class="mt-3 space-y-2">
                        <li
                            v-for="(activity, index) in day.activities"
                            :key="index"
                            class="flex gap-3 text-sm"
                        >
                            <span
                                v-if="activity.time"
                                class="w-14 shrink-0 font-medium text-muted-foreground"
                            >
                                {{ activity.time }}
                            </span>
                            <div>
                                <p class="font-medium">
                                    {{ activity.title }}
                                </p>
                                <p
                                    v-if="activity.notes"
                                    class="text-xs text-muted-foreground"
                                >
                                    {{ activity.notes }}
                                </p>
                            </div>
                        </li>
                    </ul>
                </CardContent>
            </Card>
        </div>

        <div v-if="itinerary.packing_list.length" class="space-y-2">
            <p class="text-sm font-semibold">Packing list</p>
            <div class="flex flex-wrap gap-1.5">
                <Badge
                    v-for="item in itinerary.packing_list"
                    :key="item"
                    variant="outline"
                >
                    {{ item }}
                </Badge>
            </div>
        </div>
    </div>
</template>
