<script setup lang="ts">
import { Star } from '@lucide/vue';
import { computed, ref } from 'vue';

defineProps<{
    name: string;
    label: string;
}>();

const rating = defineModel<number>({ required: true });
const hovered = ref(0);

const shown = computed(() => hovered.value || rating.value);

const meanings = ['Terrible', 'Poor', 'Okay', 'Good', 'Excellent'];
</script>

<template>
    <fieldset class="flex flex-wrap items-center gap-3">
        <legend class="sr-only">{{ label }}</legend>
        <div class="flex" @mouseleave="hovered = 0">
            <label
                v-for="star in 5"
                :key="star"
                class="cursor-pointer rounded p-1 focus-within:ring-[3px] focus-within:ring-ring/50"
                @mouseenter="hovered = star"
            >
                <input
                    v-model="rating"
                    type="radio"
                    :name="name"
                    :value="star"
                    class="sr-only"
                />
                <Star
                    class="size-7 transition-colors"
                    :class="
                        star <= shown
                            ? 'fill-amber-500 text-amber-500'
                            : 'text-muted-foreground/40'
                    "
                    aria-hidden="true"
                />
                <span class="sr-only">
                    {{ star }} star{{ star === 1 ? '' : 's' }}
                </span>
            </label>
        </div>
        <span class="text-sm text-muted-foreground">
            {{ shown > 0 ? meanings[shown - 1] : 'Choose a rating' }}
        </span>
    </fieldset>
</template>
