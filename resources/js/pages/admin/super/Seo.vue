<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { Search } from '@lucide/vue';
import { computed, ref } from 'vue';
import SeoPageAccordionItem from '@/components/admin/SeoPageAccordionItem.vue';
import PageHeader from '@/components/PageHeader.vue';
import TripPager from '@/components/TripPager.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { settings as superSettings } from '@/routes/admin/super';
import { show as seoShow } from '@/routes/admin/super/seo';
import type { Paginated, SeoPageItem } from '@/types/admin';

const props = defineProps<{
    mainPages: SeoPageItem[];
    contentPages: SeoPageItem[];
    trips: Paginated<SeoPageItem>;
    search: string;
}>();

const openKey = ref<string | null>(null);

const sections = computed(() => [
    {
        key: 'main',
        title: 'Main pages',
        description: 'The fixed pages of the site.',
        items: props.mainPages,
        empty: '',
    },
    {
        key: 'content',
        title: 'Content pages',
        description:
            'Published pages such as Terms and Privacy. Text set here is only for search engines and link previews; the page itself does not change.',
        items: props.contentPages,
        empty: 'No published content pages.',
    },
    {
        key: 'trips',
        title: `Open trips (${props.trips.total})`,
        description:
            'The default text follows the trip’s title, dates and seats. Text you set here stays the same if the trip changes.',
        items: props.trips.data,
        empty: props.search
            ? 'No open trips match your search.'
            : 'No open trips yet.',
    },
]);

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Super Admin', href: superSettings() },
            { title: 'SEO', href: seoShow() },
        ],
    },
});
</script>

<template>
    <Head title="SEO" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            title="SEO"
            description="Set the page title and meta description of every public page. Leave a field blank to use the default text shown in grey."
            :icon="Search"
        />

        <Card
            v-for="section in sections"
            :key="section.key"
            class="border-sidebar-border/70 dark:border-sidebar-border"
        >
            <CardHeader>
                <CardTitle>{{ section.title }}</CardTitle>
                <CardDescription>{{ section.description }}</CardDescription>
                <Form
                    v-if="section.key === 'trips'"
                    :action="seoShow()"
                    :options="{
                        only: ['trips', 'search'],
                        preserveScroll: true,
                        preserveState: true,
                    }"
                    class="mt-3 flex gap-2"
                >
                    <Input
                        name="search"
                        type="search"
                        aria-label="Search open trips"
                        :default-value="search"
                        placeholder="Search by trip title or destination..."
                        class="max-w-sm"
                    />
                    <Button type="submit" variant="outline">Search</Button>
                </Form>
            </CardHeader>
            <CardContent class="p-0">
                <p
                    v-if="section.items.length === 0"
                    class="px-6 pb-2 text-sm text-muted-foreground"
                >
                    {{ section.empty }}
                </p>
                <div
                    v-else
                    class="divide-y divide-border/60 border-t border-border/60"
                >
                    <SeoPageAccordionItem
                        v-for="item in section.items"
                        :key="item.key"
                        :item="item"
                        :open="openKey === item.key"
                        @update:open="openKey = $event ? item.key : null"
                    />
                </div>
                <TripPager
                    v-if="section.key === 'trips'"
                    :paginated="trips"
                    :only="['trips', 'search']"
                    class="px-6 pt-4"
                />
            </CardContent>
        </Card>
    </div>
</template>
