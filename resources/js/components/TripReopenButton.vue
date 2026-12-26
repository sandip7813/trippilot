<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { LockOpen } from '@lucide/vue';
import type { HTMLAttributes } from 'vue';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import type { ButtonVariants } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { reopen } from '@/routes/trips';

defineProps<{
    tripId: string;
    size?: ButtonVariants['size'];
    variant?: ButtonVariants['variant'];
    buttonClass?: HTMLAttributes['class'];
}>();

function showReason(errors: Record<string, string>): void {
    toast.error(errors.reopen ?? 'The trip could not be reopened.');
}
</script>

<template>
    <Form
        v-bind="reopen.form(tripId)"
        v-slot="{ processing }"
        :options="{ preserveScroll: true }"
        @error="showReason"
    >
        <Button
            type="submit"
            :size="size"
            :variant="variant"
            :class="buttonClass"
            :disabled="processing"
        >
            <Spinner v-if="processing" class="mr-1.5" />
            <LockOpen v-else class="mr-1.5 size-4" />
            Reopen trip
        </Button>
    </Form>
</template>
