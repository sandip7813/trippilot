<script setup lang="ts">
import { MapPin } from '@lucide/vue';
import TripCoverRegenerateButton from '@/components/TripCoverRegenerateButton.vue';
import TripCoverUploadButton from '@/components/TripCoverUploadButton.vue';
import { Spinner } from '@/components/ui/spinner';
import { tripActionColors } from '@/lib/tripActionColors';
import { cn } from '@/lib/utils';

withDefaults(
    defineProps<{
        exhausted: boolean;
        pending?: boolean;
        syncCoverForm: Record<string, unknown>;
        uploadCoverForm: Record<string, unknown>;
        canEdit?: boolean;
        class?: string;
    }>(),
    { canEdit: true },
);
</script>

<template>
    <div
        :class="
            cn(
                'relative overflow-hidden rounded-2xl border border-dashed border-border/70 bg-gradient-to-br from-muted/60 via-muted/30 to-background',
                $props.class,
            )
        "
    >
        <div
            class="flex min-h-40 flex-col items-center justify-center gap-3 px-4 py-8 text-center md:min-h-52"
        >
            <div
                class="flex size-12 items-center justify-center rounded-full bg-background/80 shadow-sm"
            >
                <MapPin class="size-6 text-muted-foreground" />
            </div>
            <div class="space-y-1">
                <p class="text-sm font-medium text-foreground">
                    {{
                        pending
                            ? 'Searching for a cover photo...'
                            : exhausted
                              ? 'No suitable photo found automatically'
                              : 'Destination cover photo'
                    }}
                </p>
                <p class="max-w-md text-xs text-muted-foreground">
                    {{
                        pending
                            ? 'Looking for a photo of this destination.'
                            : exhausted
                              ? 'Upload your own photo for this place.'
                              : 'We look for a photo of this destination automatically.'
                    }}
                </p>
            </div>
            <Spinner v-if="pending" class="size-6 text-muted-foreground" />
            <div
                v-else-if="canEdit"
                class="flex flex-wrap items-center justify-center gap-2"
            >
                <TripCoverRegenerateButton
                    :form-binding="syncCoverForm"
                    :has-cover="false"
                    :exhausted="exhausted"
                    :class="tripActionColors.anotherPhoto"
                />
                <TripCoverUploadButton
                    v-if="exhausted"
                    :form-binding="uploadCoverForm"
                    :class="tripActionColors.uploadPhoto"
                />
            </div>
        </div>
    </div>
</template>
