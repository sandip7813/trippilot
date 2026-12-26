import { router } from '@inertiajs/vue3';

/**
 * Marks the reloads a page makes on its own (deferred props, polling), so the
 * server keeps validation errors and toasts for the visit they belong to. See
 * app/Http/Middleware/StartSession.php.
 */
export function initializeBackgroundReloads(): void {
    router.on('before', ({ detail: { visit } }) => {
        if (visit.async && visit.method === 'get') {
            visit.headers['X-Background-Reload'] = 'true';
        }
    });
}
