<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { Lock } from '@lucide/vue';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import type { ButtonVariants } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { tripActionColors } from '@/lib/tripActionColors';
import { close as closeTrip } from '@/routes/trips';
import type { Trip } from '@/types/trip';

defineProps<{
    trip: Trip;
    size?: ButtonVariants['size'];
}>();

const open = ref(false);
</script>

<template>
    <Dialog v-model:open="open">
        <DialogTrigger as-child>
            <Button
                variant="outline"
                :size="size"
                :class="tripActionColors.close"
            >
                <Lock class="mr-1.5 size-4" />
                Close trip
            </Button>
        </DialogTrigger>
        <DialogContent>
            <DialogHeader>
                <DialogTitle>Close this trip?</DialogTitle>
                <DialogDescription>
                    "{{ trip.title }}" will move to your closed trips and can't
                    be edited or shared until you reopen it. Expenses can still
                    be added and settled.
                    <template v-if="trip.share_url"
                        >Its view-only link stops working until then.</template
                    >
                    <template v-if="trip.visibility === 'public'">
                        Its public page stays online, but nobody can request to
                        join.
                    </template>
                </DialogDescription>
            </DialogHeader>
            <DialogFooter>
                <DialogClose as-child>
                    <Button variant="outline">Cancel</Button>
                </DialogClose>
                <Form
                    v-bind="closeTrip.form(trip.id)"
                    v-slot="{ processing }"
                    @success="open = false"
                >
                    <Button type="submit" :disabled="processing">
                        <Spinner v-if="processing" class="mr-2" />
                        Close trip
                    </Button>
                </Form>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
