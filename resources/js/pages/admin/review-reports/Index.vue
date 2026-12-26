<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { MessageSquareWarning } from '@lucide/vue';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
import StarRating from '@/components/StarRating.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Spinner } from '@/components/ui/spinner';
import { hide, keep } from '@/routes/admin/review-reports';
import { show as showTraveler } from '@/routes/travelers';

type ModeratedReview = {
    id: string;
    rating: number;
    comment: string | null;
    reply: string | null;
    reviewer_name: string;
    reviewee_id: number;
    reviewee_name: string;
    report_reason: string | null;
    report_message: string | null;
    reported_at: string | null;
};

defineProps<{
    reported: ModeratedReview[];
    hidden: ModeratedReview[];
}>();

const reasonLabels: Record<string, string> = {
    untrue: "It isn't true",
    abusive: 'Abusive or hateful',
    private_information: 'Shares private information',
    other: 'Other',
};
</script>

<template>
    <Head title="Reported reviews" />

    <div class="mx-auto flex w-full max-w-4xl flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            title="Reported reviews"
            description="Reviews that the reviewed person asked you to check"
            :icon="MessageSquareWarning"
        />

        <EmptyState
            v-if="reported.length === 0"
            :icon="MessageSquareWarning"
            title="No reported reviews"
            description="Reviews travelers report show up here."
        />

        <template
            v-for="section in [
                { title: null, reviews: reported, isHidden: false },
                { title: 'Hidden reviews', reviews: hidden, isHidden: true },
            ]"
            :key="section.title ?? 'reported'"
        >
            <h2
                v-if="section.title && section.reviews.length > 0"
                class="mt-4 text-lg font-semibold"
            >
                {{ section.title }}
            </h2>
            <Card
                v-for="review in section.reviews"
                :key="review.id"
                class="card-vibrant overflow-hidden !pt-0"
            >
                <div class="brand-gradient h-1" />
                <CardContent class="space-y-3 pt-2">
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <p class="text-sm">
                            <span class="font-semibold">{{
                                review.reviewer_name
                            }}</span>
                            about
                            <Link
                                :href="showTraveler(review.reviewee_id)"
                                class="font-semibold underline underline-offset-2"
                                >{{ review.reviewee_name }}</Link
                            >
                        </p>
                        <StarRating :rating="review.rating" />
                    </div>
                    <p
                        class="text-sm break-words whitespace-pre-line"
                        :class="review.comment ? '' : 'text-muted-foreground'"
                    >
                        {{ review.comment ?? 'No comment, only stars.' }}
                    </p>
                    <p
                        v-if="review.reply"
                        class="rounded-lg bg-muted/40 px-4 py-3 text-sm break-words whitespace-pre-line"
                    >
                        Reply: {{ review.reply }}
                    </p>
                    <div
                        v-if="review.report_reason"
                        class="flex flex-wrap items-center gap-2 text-sm text-muted-foreground"
                    >
                        <Badge variant="secondary">{{
                            reasonLabels[review.report_reason] ??
                            review.report_reason
                        }}</Badge>
                        {{ review.report_message }}
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <Form
                            v-if="!section.isHidden"
                            v-bind="hide.form(review.id)"
                            v-slot="{ processing }"
                            :options="{ preserveScroll: true }"
                        >
                            <Button
                                type="submit"
                                variant="destructive"
                                size="sm"
                                :disabled="processing"
                            >
                                <Spinner v-if="processing" />
                                Hide review
                            </Button>
                        </Form>
                        <Form
                            v-bind="keep.form(review.id)"
                            v-slot="{ processing }"
                            :options="{ preserveScroll: true }"
                        >
                            <Button
                                type="submit"
                                variant="outline"
                                size="sm"
                                :disabled="processing"
                            >
                                <Spinner v-if="processing" />
                                {{
                                    section.isHidden
                                        ? 'Show again'
                                        : 'Keep review'
                                }}
                            </Button>
                        </Form>
                    </div>
                </CardContent>
            </Card>
        </template>
    </div>
</template>
