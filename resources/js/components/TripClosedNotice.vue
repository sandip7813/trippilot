<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { Lock } from '@lucide/vue';
import TripReopenButton from '@/components/TripReopenButton.vue';
import { Button } from '@/components/ui/button';
import { unpublish } from '@/routes/trips';
import type { Trip } from '@/types/trip';

defineProps<{ trip: Trip }>();
</script>

<template>
    <div class="rounded-lg border bg-muted/40 p-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex min-w-0 items-start gap-2">
                <Lock class="mt-0.5 size-4 shrink-0 text-muted-foreground" />
                <div>
                    <p class="text-sm font-medium">This trip is closed</p>
                    <p class="text-sm text-muted-foreground">
                        It can't be edited or shared. The expense sheet still
                        works as before.
                    </p>
                </div>
            </div>
            <TripReopenButton
                v-if="trip.is_owner"
                :trip-id="trip.id"
                size="sm"
            />
        </div>
        <Form
            v-if="trip.is_owner && trip.visibility === 'public'"
            v-bind="unpublish.form(trip.id)"
            v-slot="{ processing }"
            class="mt-3 flex flex-wrap items-center justify-between gap-3 border-t pt-3"
        >
            <p class="text-sm text-muted-foreground">
                Its public page is still online, without join requests.
            </p>
            <Button
                type="submit"
                variant="outline"
                size="sm"
                :disabled="processing"
            >
                Unpublish
            </Button>
        </Form>
    </div>
</template>
