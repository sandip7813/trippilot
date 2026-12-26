import { router, usePage } from '@inertiajs/vue3';

/**
 * Saving something cancels the deferred props (weather, hotels, ...) a page is
 * still loading. A save that refreshes only some props never asks for them
 * again, which leaves their loading skeletons up. This requests them again.
 */
export function initializeCancelledDeferredProps(): void {
    let component = '';
    let deferredGroups: string[][] = [];

    router.on('navigate', ({ detail: { page } }) => {
        component = page.component;
        deferredGroups = Object.values(
            page.initialDeferredProps ?? page.deferredProps ?? {},
        );
    });

    router.on('finish', ({ detail: { visit } }) => {
        const page = usePage();

        if (
            !visit.completed ||
            visit.method === 'get' ||
            visit.only.length === 0 ||
            page.component !== component
        ) {
            return;
        }

        for (const group of deferredGroups) {
            const missing = group.filter(
                (prop) => page.props[prop] === undefined,
            );

            if (missing.length > 0) {
                router.reload({ only: missing, preserveErrors: true });
            }
        }
    });
}
