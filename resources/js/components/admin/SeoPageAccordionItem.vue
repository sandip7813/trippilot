<script setup lang="ts">
import { Form, usePage } from '@inertiajs/vue3';
import { ChevronDown, ExternalLink } from '@lucide/vue';
import { computed, ref } from 'vue';
import SeoSettingsController from '@/actions/App/Http/Controllers/Admin/Super/SeoSettingsController';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { SeoPageItem } from '@/types/admin';

const props = defineProps<{
    item: SeoPageItem;
}>();

const isOpen = defineModel<boolean>('open', { required: true });

const siteName = usePage().props.name;
const title = ref(props.item.title ?? '');
const description = ref(props.item.description ?? '');

const isCustomised = computed(
    () => props.item.title !== null || props.item.description !== null,
);
const previewTitle = computed(
    () => `${title.value.trim() || props.item.default_title} - ${siteName}`,
);
const previewDescription = computed(
    () => description.value.trim() || props.item.default_description,
);
</script>

<template>
    <!-- Kept mounted while closed so unsaved text is not lost. -->
    <Collapsible v-model:open="isOpen" :unmount-on-hide="false">
        <CollapsibleTrigger
            class="flex w-full items-center gap-3 px-4 py-3 text-left transition-colors hover:bg-muted/50 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none focus-visible:ring-inset sm:px-6"
        >
            <span class="min-w-0 flex-1">
                <span class="block truncate font-medium">{{ item.label }}</span>
                <span class="block truncate text-xs text-muted-foreground">
                    {{ item.path }}
                </span>
            </span>
            <Badge :variant="isCustomised ? 'default' : 'outline'">
                {{ isCustomised ? 'Custom' : 'Default' }}
            </Badge>
            <ChevronDown
                class="size-4 shrink-0 text-muted-foreground transition-transform"
                :class="{ 'rotate-180': isOpen }"
            />
        </CollapsibleTrigger>

        <CollapsibleContent>
            <Form
                v-bind="SeoSettingsController.update.form()"
                v-slot="{ errors, processing }"
                class="space-y-4 px-4 pt-2 pb-5 sm:px-6"
                :options="{ preserveScroll: true }"
            >
                <input type="hidden" name="page" :value="item.key" />

                <div class="grid gap-1.5">
                    <Label :for="`${item.key}-title`">Page title</Label>
                    <Input
                        :id="`${item.key}-title`"
                        v-model="title"
                        name="title"
                        :placeholder="item.default_title"
                        maxlength="70"
                    />
                    <p class="text-xs text-muted-foreground">
                        {{ title.length }}/70 · aim for under 50. The site name
                        is added at the end.
                    </p>
                    <InputError :message="errors.title" />
                </div>

                <div class="grid gap-1.5">
                    <Label :for="`${item.key}-description`">
                        Meta description
                    </Label>
                    <textarea
                        :id="`${item.key}-description`"
                        v-model="description"
                        name="description"
                        :placeholder="item.default_description ?? ''"
                        maxlength="200"
                        rows="3"
                        class="flex w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs transition-colors placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    />
                    <p class="text-xs text-muted-foreground">
                        {{ description.length }}/200 · aim for 120–160.
                    </p>
                    <InputError :message="errors.description" />
                </div>

                <div class="rounded-md border border-border/60 bg-muted/30 p-3">
                    <p class="text-xs text-muted-foreground">Search preview</p>
                    <p
                        class="mt-1 truncate text-base text-blue-700 dark:text-blue-400"
                    >
                        {{ previewTitle }}
                    </p>
                    <p
                        v-if="previewDescription"
                        class="line-clamp-2 text-sm text-muted-foreground"
                    >
                        {{ previewDescription }}
                    </p>
                </div>

                <InputError :message="errors.page" />

                <div class="flex flex-wrap items-center justify-end gap-2">
                    <Button variant="outline" size="sm" as-child>
                        <a :href="item.path" target="_blank" rel="noopener">
                            <ExternalLink class="size-4" />
                            View page
                        </a>
                    </Button>
                    <Button type="submit" size="sm" :disabled="processing">
                        {{ processing ? 'Saving...' : 'Save' }}
                    </Button>
                </div>
            </Form>
        </CollapsibleContent>
    </Collapsible>
</template>
