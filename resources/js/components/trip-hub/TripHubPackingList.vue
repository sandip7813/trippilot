<script setup lang="ts">
import { Form, router } from '@inertiajs/vue3';
import { Plus, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { destroy, store, update } from '@/routes/trips/packing';
import type { PackingItem } from '@/types/trip';

const props = defineProps<{
    tripId: string;
    items: PackingItem[];
    /** Closed trips show the list without letting it change. */
    readOnly?: boolean;
}>();

const newLabel = ref('');

const packedCount = computed(
    () => props.items.filter((item) => item.is_packed).length,
);
const packedPercent = computed(() =>
    props.items.length === 0
        ? 0
        : Math.round((packedCount.value / props.items.length) * 100),
);

type PageWithPacking = { packing: PackingItem[] };

const visitOptions = {
    preserveScroll: true,
    only: ['packing'],
    onError: () => {
        toast.error('That change could not be saved. Please try again.');
    },
};

function setPacked(item: PackingItem, isPacked: boolean): void {
    router
        .optimistic<PageWithPacking>((page) => ({
            packing: page.packing.map((current) =>
                current.id === item.id
                    ? { ...current, is_packed: isPacked }
                    : current,
            ),
        }))
        .patch(
            update({ trip: props.tripId, item: item.id }).url,
            { is_packed: isPacked },
            visitOptions,
        );
}

function removeItem(item: PackingItem): void {
    router
        .optimistic<PageWithPacking>((page) => ({
            packing: page.packing.filter((current) => current.id !== item.id),
        }))
        .delete(
            destroy({ trip: props.tripId, item: item.id }).url,
            visitOptions,
        );
}
</script>

<template>
    <Card class="card-vibrant overflow-hidden pt-0">
        <div class="h-1 bg-gradient-to-r from-lime-500 to-emerald-500" />
        <CardContent class="space-y-5">
            <div v-if="items.length > 0" class="space-y-2">
                <div class="flex items-center justify-between gap-3 text-sm">
                    <span class="font-medium" aria-live="polite">
                        {{
                            packedCount === items.length
                                ? 'Everything is packed'
                                : `${packedCount} of ${items.length} packed`
                        }}
                    </span>
                    <span class="text-xs text-muted-foreground">
                        Only you see this list
                    </span>
                </div>
                <div class="h-2 overflow-hidden rounded-full bg-muted">
                    <div
                        class="h-full rounded-full bg-gradient-to-r from-lime-500 to-emerald-500 transition-all"
                        :style="{ width: `${packedPercent}%` }"
                    />
                </div>
            </div>
            <p v-else class="text-sm text-muted-foreground">
                {{
                    readOnly
                        ? 'Nothing was added to this list.'
                        : 'Your list is empty. Add what you want to bring. Only you see this list.'
                }}
            </p>

            <Form
                v-if="!readOnly"
                v-bind="store.form(tripId)"
                v-slot="{ errors, processing }"
                :options="{ preserveScroll: true, only: ['packing'] }"
                @success="newLabel = ''"
            >
                <div class="flex gap-2">
                    <Input
                        v-model="newLabel"
                        name="label"
                        maxlength="120"
                        placeholder="Add an item, e.g. Power bank"
                        aria-label="Item to pack"
                        autocomplete="off"
                    />
                    <Button type="submit" :disabled="processing">
                        <Spinner v-if="processing" />
                        <Plus v-else class="size-4" />
                        Add
                    </Button>
                </div>
                <InputError :message="errors.label" class="mt-2" />
            </Form>

            <ul v-if="items.length > 0" class="grid gap-x-6 sm:grid-cols-2">
                <li
                    v-for="item in items"
                    :key="item.id"
                    class="flex items-center gap-3 border-b border-border/60 py-1"
                >
                    <Checkbox
                        :id="`packing-${item.id}`"
                        :model-value="item.is_packed"
                        :disabled="readOnly"
                        class="size-5"
                        @update:model-value="
                            (value) => setPacked(item, value === true)
                        "
                    />
                    <Label
                        :for="`packing-${item.id}`"
                        class="min-w-0 flex-1 cursor-pointer py-2 leading-snug font-normal break-words"
                        :class="
                            item.is_packed
                                ? 'text-muted-foreground line-through'
                                : ''
                        "
                    >
                        {{ item.label }}
                    </Label>
                    <Button
                        v-if="!readOnly"
                        type="button"
                        variant="ghost"
                        size="icon"
                        class="size-8 text-muted-foreground hover:text-destructive"
                        :aria-label="`Remove ${item.label}`"
                        @click="removeItem(item)"
                    >
                        <X class="size-4" />
                    </Button>
                </li>
            </ul>
        </CardContent>
    </Card>
</template>
