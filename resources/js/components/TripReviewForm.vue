<script setup lang="ts">
import { Form, Link } from '@inertiajs/vue3';
import { EyeOff, Trash2 } from '@lucide/vue';
import { ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import StarRatingInput from '@/components/StarRatingInput.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import UserAvatar from '@/components/UserAvatar.vue';
import { destroy as deleteReview } from '@/routes/reviews';
import { show as showTraveler } from '@/routes/travelers';
import { store as saveReview } from '@/routes/trips/reviews';

export type ReviewablePerson = {
    id: number;
    name: string;
    avatar: string | null;
    is_organizer: boolean;
    can_view_profile: boolean;
    review: {
        id: string;
        rating: number;
        comment: string | null;
        reply: string | null;
        is_hidden: boolean;
    } | null;
};

const props = defineProps<{
    tripId: string;
    person: ReviewablePerson;
}>();

const rating = ref(props.person.review?.rating ?? 0);
const comment = ref(props.person.review?.comment ?? '');

watch(
    () => props.person.review?.id,
    (id) => {
        if (!id) {
            rating.value = 0;
            comment.value = '';
        }
    },
);
</script>

<template>
    <Card class="card-vibrant overflow-hidden !pt-0">
        <div class="brand-gradient h-1" />
        <CardContent class="space-y-4 pt-2">
            <div class="flex items-center justify-between gap-3">
                <div class="flex min-w-0 items-center gap-3">
                    <UserAvatar
                        :src="person.avatar"
                        :name="person.name"
                        class="size-10"
                    />
                    <div class="min-w-0">
                        <h2 class="truncate font-semibold">
                            <Link
                                v-if="person.can_view_profile"
                                :href="showTraveler(person.id)"
                                class="hover:underline"
                                >{{ person.name }}</Link
                            >
                            <template v-else>{{ person.name }}</template>
                        </h2>
                        <p class="text-xs text-muted-foreground">
                            {{
                                person.is_organizer
                                    ? 'Organizer'
                                    : 'Travel companion'
                            }}
                        </p>
                    </div>
                </div>
                <Badge v-if="person.review" variant="secondary">
                    {{ person.review.is_hidden ? 'Hidden' : 'Reviewed' }}
                </Badge>
            </div>

            <p
                v-if="person.review?.is_hidden"
                class="flex items-start gap-2 rounded-lg bg-muted/50 p-3 text-sm text-muted-foreground"
            >
                <EyeOff class="mt-0.5 size-4 shrink-0" />
                Our team hid this review, so it isn't shown and can't be
                changed.
            </p>

            <Form
                v-else
                v-bind="saveReview.form({ trip: tripId, reviewee: person.id })"
                v-slot="{ errors, processing }"
                :options="{ preserveScroll: true }"
                class="space-y-4"
            >
                <div>
                    <StarRatingInput
                        v-model="rating"
                        name="rating"
                        :label="`Rate ${person.name}`"
                    />
                    <InputError :message="errors.rating" />
                </div>
                <div class="grid gap-2">
                    <Label :for="`comment-${person.id}`"
                        >Comment (optional)</Label
                    >
                    <textarea
                        :id="`comment-${person.id}`"
                        v-model="comment"
                        name="comment"
                        rows="3"
                        maxlength="1000"
                        placeholder="What should other travelers know?"
                        class="flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    />
                    <InputError :message="errors.comment ?? errors.review" />
                </div>
                <Button type="submit" size="sm" :disabled="processing">
                    <Spinner v-if="processing" />
                    {{ person.review ? 'Update review' : 'Post review' }}
                </Button>
            </Form>

            <div
                v-if="person.review?.reply"
                class="rounded-lg border-l-4 border-primary/40 bg-muted/40 px-4 py-3"
            >
                <p class="text-xs font-medium text-muted-foreground">
                    Reply from {{ person.name }}
                </p>
                <p class="mt-1 text-sm break-words whitespace-pre-line">
                    {{ person.review.reply }}
                </p>
            </div>

            <Form
                v-if="person.review && !person.review.is_hidden"
                v-bind="deleteReview.form(person.review.id)"
                v-slot="{ processing }"
                :options="{ preserveScroll: true }"
            >
                <Button
                    type="submit"
                    size="sm"
                    variant="ghost"
                    class="text-muted-foreground hover:text-destructive"
                    :disabled="processing"
                >
                    <Trash2 class="size-4" />
                    Delete review
                </Button>
            </Form>
        </CardContent>
    </Card>
</template>
