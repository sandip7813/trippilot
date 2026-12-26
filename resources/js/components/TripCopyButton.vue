<script setup lang="ts">
import { Form, Link, usePage } from '@inertiajs/vue3';
import { Copy } from '@lucide/vue';
import { computed, ref, useId } from 'vue';
import type { HTMLAttributes } from 'vue';
import DatePickerField from '@/components/DatePickerField.vue';
import InputError from '@/components/InputError.vue';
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
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { formatDisplayDate, isoToday } from '@/lib/dates';
import type { RouteDefinition } from '@/wayfinder';

const props = defineProps<{
    /** Where the copy form is posted. */
    action: RouteDefinition<'post'>;
    /** Where guests go: they log in or sign up, then come back to copy. */
    guestHref?: string;
    title: string;
    startDate: string | null;
    travelers?: number;
    /** Someone else's trip: say what is left out of the copy. */
    isOwnTrip?: boolean;
    /** Show the dialog straight away, for people back from logging in. */
    openInitially?: boolean;
    size?: ButtonVariants['size'];
    variant?: ButtonVariants['variant'];
    buttonClass?: HTMLAttributes['class'];
}>();

const page = usePage();
const isGuest = computed(() => !page.props.auth?.user);

const fieldId = useId();
const open = ref(Boolean(props.openInitially) && !isGuest.value);

const defaultTitle = props.isOwnTrip
    ? `${props.title.slice(0, 248)} (copy)`
    : props.title;
const newStartDate = ref(
    props.startDate && props.startDate >= isoToday() ? props.startDate : '',
);
</script>

<template>
    <Button
        v-if="isGuest && guestHref"
        :variant="variant"
        :size="size"
        :class="buttonClass"
        as-child
    >
        <Link :href="guestHref" rel="nofollow">
            <Copy class="mr-1.5 size-4" />
            Copy this trip
        </Link>
    </Button>
    <Button
        v-else
        type="button"
        :variant="variant"
        :size="size"
        :class="buttonClass"
        @click="open = true"
    >
        <Copy class="mr-1.5 size-4" />
        Copy trip
    </Button>

    <Dialog v-model:open="open">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>Copy this trip</DialogTitle>
                <DialogDescription>
                    You get your own private trip with the route and plan shown
                    here, moved to your dates.
                    {{
                        isOwnTrip
                            ? "Expenses, chat and people you invited aren't copied."
                            : "The organizer isn't told, and their trip doesn't change."
                    }}
                </DialogDescription>
            </DialogHeader>

            <Form
                :action="action.url"
                :method="action.method"
                class="space-y-4"
                v-slot="{ errors, processing }"
                @success="open = false"
            >
                <div class="grid gap-2">
                    <Label :for="`${fieldId}-title`">Trip name</Label>
                    <Input
                        :id="`${fieldId}-title`"
                        name="title"
                        :default-value="defaultTitle"
                        maxlength="255"
                        required
                    />
                    <InputError :message="errors.title" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid content-start gap-2">
                        <Label
                            :id="`${fieldId}-start-label`"
                            :for="`${fieldId}-start`"
                        >
                            Start date
                        </Label>
                        <input
                            type="hidden"
                            name="start_date"
                            :value="newStartDate"
                        />
                        <DatePickerField
                            :id="`${fieldId}-start`"
                            v-model="newStartDate"
                            :min="isoToday()"
                        />
                        <p
                            v-if="startDate"
                            class="text-xs text-muted-foreground"
                        >
                            The original starts
                            {{ formatDisplayDate(startDate) }}.
                        </p>
                        <InputError :message="errors.start_date" />
                    </div>

                    <div class="grid content-start gap-2">
                        <Label :for="`${fieldId}-travelers`">Travelers</Label>
                        <Input
                            :id="`${fieldId}-travelers`"
                            name="travelers"
                            type="number"
                            min="1"
                            max="50"
                            :default-value="travelers ?? 1"
                            required
                        />
                        <InputError :message="errors.travelers" />
                    </div>
                </div>

                <DialogFooter>
                    <DialogClose as-child>
                        <Button type="button" variant="outline">Cancel</Button>
                    </DialogClose>
                    <Button type="submit" :disabled="processing">
                        <Spinner v-if="processing" class="mr-2" />
                        Copy trip
                    </Button>
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>
