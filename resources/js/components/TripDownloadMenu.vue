<script setup lang="ts">
import { CalendarPlus, Download, FileText } from '@lucide/vue';
import type { HTMLAttributes } from 'vue';
import { Button } from '@/components/ui/button';
import type { ButtonVariants } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { calendar, pdf } from '@/routes/trips/itinerary';

defineProps<{
    tripId: string;
    size?: ButtonVariants['size'];
    buttonClass?: HTMLAttributes['class'];
}>();
</script>

<template>
    <DropdownMenu>
        <DropdownMenuTrigger as-child>
            <Button
                type="button"
                variant="outline"
                :size="size"
                :class="buttonClass"
            >
                <Download class="mr-1.5 size-4" />
                Download
            </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end" class="w-64">
            <DropdownMenuItem as-child>
                <a :href="pdf(tripId).url" download class="cursor-pointer">
                    <FileText class="size-4" />
                    <span>
                        Itinerary PDF
                        <span class="block text-xs text-muted-foreground">
                            To print or send, without your budget
                        </span>
                    </span>
                </a>
            </DropdownMenuItem>
            <DropdownMenuItem as-child>
                <a :href="calendar(tripId).url" download class="cursor-pointer">
                    <CalendarPlus class="size-4" />
                    <span>
                        Calendar file
                        <span class="block text-xs text-muted-foreground">
                            For Google, Apple or Outlook calendar
                        </span>
                    </span>
                </a>
            </DropdownMenuItem>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
