<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Check, Copy, Link2, MessageCircle } from '@lucide/vue';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    destroy as destroyShareLink,
    store as storeShareLink,
} from '@/routes/trips/share-link';

const props = defineProps<{
    tripId: string;
    tripTitle: string;
    /** Null while the share link is off. */
    shareUrl: string | null;
}>();

const saving = ref(false);
const copied = ref(false);

const whatsAppUrl = computed(
    () =>
        `https://wa.me/?text=${encodeURIComponent(
            `Check out my trip plan "${props.tripTitle}": ${props.shareUrl}`,
        )}`,
);

const visitOptions = {
    preserveScroll: true,
    preserveState: true,
    onStart: () => {
        saving.value = true;
    },
    onFinish: () => {
        saving.value = false;
    },
};

function turnOn(): void {
    router.post(storeShareLink(props.tripId).url, {}, visitOptions);
}

function turnOff(): void {
    router.delete(destroyShareLink(props.tripId).url, visitOptions);
}

async function copyLink(): Promise<void> {
    if (!props.shareUrl) {
        return;
    }

    try {
        await navigator.clipboard.writeText(props.shareUrl);
        copied.value = true;
        window.setTimeout(() => {
            copied.value = false;
        }, 2000);
    } catch {
        toast.error('Could not copy. Select the link and copy it yourself.');
    }
}

function selectAll(event: FocusEvent): void {
    (event.target as HTMLInputElement).select();
}
</script>

<template>
    <div class="min-w-0 space-y-3">
        <template v-if="shareUrl">
            <div class="space-y-1.5">
                <Label for="trip-share-url">View-only link</Label>
                <div class="flex gap-2">
                    <Input
                        id="trip-share-url"
                        :model-value="shareUrl"
                        readonly
                        class="min-w-0 flex-1"
                        @focus="selectAll"
                    />
                    <Button type="button" variant="outline" @click="copyLink">
                        <component
                            :is="copied ? Check : Copy"
                            class="mr-2 size-4"
                        />
                        {{ copied ? 'Copied' : 'Copy' }}
                    </Button>
                </div>
            </div>
            <Button
                as-child
                variant="outline"
                class="w-full border-0 bg-emerald-700 text-white hover:bg-emerald-800 hover:text-white dark:bg-emerald-700 dark:hover:bg-emerald-800"
            >
                <a
                    :href="whatsAppUrl"
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    <MessageCircle class="mr-2 size-4" />
                    Share on WhatsApp
                </a>
            </Button>
        </template>
        <Button
            v-else
            type="button"
            class="w-full"
            :disabled="saving"
            @click="turnOn"
        >
            <Link2 class="mr-2 size-4" />
            Create view-only link
        </Button>

        <p class="text-xs text-muted-foreground">
            Anyone with the link can see your first name, the route, dates,
            stops and itinerary, without logging in. Budget, trip notes,
            expenses and chat stay private.
        </p>

        <Button
            v-if="shareUrl"
            type="button"
            variant="ghost"
            size="sm"
            class="-ml-2 text-destructive hover:text-destructive"
            :disabled="saving"
            @click="turnOff"
        >
            Turn off link
        </Button>
    </div>
</template>
