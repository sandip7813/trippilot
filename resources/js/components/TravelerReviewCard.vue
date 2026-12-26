<script setup lang="ts">
import { Form, Link } from '@inertiajs/vue3';
import { Flag, MessageSquareReply } from '@lucide/vue';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import StarRating from '@/components/StarRating.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import UserAvatar from '@/components/UserAvatar.vue';
import { formatDisplayDate } from '@/lib/dates';
import { show as openTripShow } from '@/routes/open-trips';
import {
    reply as replyToReview,
    report as reportReview,
} from '@/routes/reviews';
import type { TravelerReview } from '@/types/review';

const props = defineProps<{
    review: TravelerReview;
    /** The reviewed person, who wrote the reply. */
    travelerName: string;
}>();

const isReplying = ref(false);
const reportOpen = ref(false);
const replyText = ref('');
const reportReason = ref('untrue');
const reportMessage = ref('');

const fieldClass =
    'flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50';

function startReply(): void {
    replyText.value = props.review.reply ?? '';
    isReplying.value = true;
}
</script>

<template>
    <Card>
        <CardContent class="space-y-3">
            <div class="flex items-start justify-between gap-3">
                <div class="flex min-w-0 items-center gap-3">
                    <UserAvatar
                        :src="review.reviewer.avatar"
                        :name="review.reviewer.name"
                        class="size-10"
                    />
                    <div class="min-w-0">
                        <p class="truncate font-semibold">
                            {{ review.reviewer.name }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            Rated {{ travelerName }} as
                            {{ review.role_label.toLowerCase() }}
                            <template v-if="review.trip">
                                ·
                                <Link
                                    :href="openTripShow(review.trip.id)"
                                    class="underline underline-offset-2 hover:text-foreground"
                                    >{{ review.trip.title }}</Link
                                >
                            </template>
                        </p>
                    </div>
                </div>
                <div class="flex shrink-0 flex-col items-end gap-1">
                    <StarRating :rating="review.rating" />
                    <span class="text-xs text-muted-foreground">
                        {{ formatDisplayDate(review.created_at?.slice(0, 10)) }}
                    </span>
                </div>
            </div>

            <p
                v-if="review.comment"
                class="text-sm break-words whitespace-pre-line"
            >
                {{ review.comment }}
            </p>

            <div
                v-if="review.reply && !isReplying"
                class="rounded-lg border-l-4 border-primary/40 bg-muted/40 px-4 py-3"
            >
                <p class="text-xs font-medium text-muted-foreground">
                    Reply from {{ travelerName }}
                </p>
                <p class="mt-1 text-sm break-words whitespace-pre-line">
                    {{ review.reply }}
                </p>
            </div>

            <Form
                v-if="isReplying"
                v-bind="replyToReview.form(review.id)"
                v-slot="{ errors, processing }"
                :options="{ preserveScroll: true }"
                class="space-y-2"
                @success="isReplying = false"
            >
                <Label :for="`reply-${review.id}`">Your public reply</Label>
                <textarea
                    :id="`reply-${review.id}`"
                    v-model="replyText"
                    name="reply"
                    rows="3"
                    maxlength="1000"
                    :class="fieldClass"
                />
                <p v-if="review.reply" class="text-xs text-muted-foreground">
                    Leave it empty to remove your reply.
                </p>
                <InputError :message="errors.reply" />
                <div class="flex gap-2">
                    <Button type="submit" size="sm" :disabled="processing">
                        <Spinner v-if="processing" />
                        Save reply
                    </Button>
                    <Button
                        type="button"
                        size="sm"
                        variant="ghost"
                        @click="isReplying = false"
                    >
                        Cancel
                    </Button>
                </div>
            </Form>

            <div
                v-else-if="
                    review.can_reply || review.can_report || review.is_reported
                "
                class="flex flex-wrap items-center gap-2"
            >
                <Button
                    v-if="review.can_reply"
                    size="sm"
                    variant="outline"
                    @click="startReply"
                >
                    <MessageSquareReply class="size-4" />
                    {{ review.reply ? 'Edit reply' : 'Reply' }}
                </Button>
                <Button
                    v-if="review.can_report"
                    size="sm"
                    variant="ghost"
                    class="text-muted-foreground"
                    @click="reportOpen = true"
                >
                    <Flag class="size-4" />
                    Report
                </Button>
                <span
                    v-else-if="review.is_reported"
                    class="text-xs text-muted-foreground"
                >
                    You reported this review.
                </span>
            </div>
        </CardContent>

        <Dialog v-model:open="reportOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Report this review</DialogTitle>
                    <DialogDescription>
                        Our team will check it and may hide it. The reviewer
                        isn't told.
                    </DialogDescription>
                </DialogHeader>
                <Form
                    v-bind="reportReview.form(review.id)"
                    v-slot="{ errors, processing }"
                    :options="{ preserveScroll: true }"
                    class="space-y-4"
                    @success="reportOpen = false"
                >
                    <div class="grid gap-2">
                        <Label :for="`reason-${review.id}`">Reason</Label>
                        <select
                            :id="`reason-${review.id}`"
                            v-model="reportReason"
                            name="reason"
                            :class="fieldClass"
                        >
                            <option value="untrue">It isn't true</option>
                            <option value="abusive">Abusive or hateful</option>
                            <option value="private_information">
                                Shares private information
                            </option>
                            <option value="other">Other</option>
                        </select>
                        <InputError :message="errors.reason" />
                    </div>
                    <div class="grid gap-2">
                        <Label :for="`message-${review.id}`"
                            >Details (optional)</Label
                        >
                        <textarea
                            :id="`message-${review.id}`"
                            v-model="reportMessage"
                            name="message"
                            rows="3"
                            maxlength="2000"
                            :class="fieldClass"
                        />
                        <InputError :message="errors.message" />
                    </div>
                    <Button type="submit" :disabled="processing">
                        <Spinner v-if="processing" />
                        Send report
                    </Button>
                </Form>
            </DialogContent>
        </Dialog>
    </Card>
</template>
