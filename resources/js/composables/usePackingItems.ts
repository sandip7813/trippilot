import { useHttp } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import { destroy, store, update } from '@/routes/trips/packing';
import type { PackingItem } from '@/types/trip';

/**
 * Changed lists by trip, each with the server list it started from. The
 * browser's back button restores the old page data; this restores the changes.
 */
const changedLists = new Map<string, { from: string; items: PackingItem[] }>();

/**
 * The traveler's packing checklist, kept apart from the page props. Changes
 * are saved with background requests rather than Inertia visits, because a
 * visit cancels the weather, hotels and other data the page is still loading.
 */
export function usePackingItems(
    tripId: string,
    fromServer: () => PackingItem[] | null,
) {
    const serverList = computed(() => JSON.stringify(fromServer()));
    const items = ref<PackingItem[] | null>(null);

    watch(
        serverList,
        (list) => {
            const changed = changedLists.get(tripId);

            items.value =
                changed?.from === list
                    ? changed.items
                    : (JSON.parse(list) as PackingItem[] | null);
        },
        { immediate: true },
    );

    const unpackedCount = computed(
        () => items.value?.filter((item) => !item.is_packed).length ?? 0,
    );

    const newItem = useHttp<{ label: string }, { item: PackingItem }>({
        label: '',
    });

    function change(apply: (current: PackingItem[]) => PackingItem[]): void {
        items.value = apply(items.value ?? []);
        changedLists.set(tripId, {
            from: serverList.value,
            items: items.value,
        });
    }

    function reportFailure(): void {
        toast.error('That change could not be saved. Please try again.');
    }

    function markPacked(id: string, isPacked: boolean): void {
        change((current) =>
            current.map((item) =>
                item.id === id ? { ...item, is_packed: isPacked } : item,
            ),
        );
    }

    /** Quick ticks on one item are saved in order, so the last one wins. */
    const lastSaves = new Map<string, Promise<unknown>>();

    function savePacked(id: string, isPacked: boolean): Promise<unknown> {
        const save = (lastSaves.get(id) ?? Promise.resolve())
            .catch(() => undefined)
            .then(() =>
                useHttp({ is_packed: isPacked }).patch(
                    update({ trip: tripId, item: id }).url,
                ),
            );

        lastSaves.set(id, save);

        return save;
    }

    async function setPacked(
        item: PackingItem,
        isPacked: boolean,
    ): Promise<void> {
        markPacked(item.id, isPacked);

        try {
            await savePacked(item.id, isPacked);
        } catch {
            markPacked(item.id, !isPacked);
            reportFailure();
        }
    }

    async function remove(item: PackingItem): Promise<void> {
        const position = (items.value ?? []).indexOf(item);
        change((current) => current.filter(({ id }) => id !== item.id));

        try {
            await useHttp({}).delete(
                destroy({ trip: tripId, item: item.id }).url,
            );
        } catch {
            change((current) => current.toSpliced(position, 0, item));
            reportFailure();
        }
    }

    async function add(): Promise<void> {
        newItem.clearErrors();

        try {
            const response = await newItem.post(store(tripId).url);

            if (response?.item) {
                change((current) => [...current, response.item]);
                newItem.reset();
            }
        } catch {
            reportFailure();
        }
    }

    return { items, unpackedCount, newItem, setPacked, remove, add };
}

export type PackingChecklist = ReturnType<typeof usePackingItems>;
