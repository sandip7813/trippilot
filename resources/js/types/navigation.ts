import type { InertiaLinkProps } from '@inertiajs/vue3';
import type { LucideIcon } from '@lucide/vue';

export type BreadcrumbItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
};

export type NavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: LucideIcon;
    isActive?: boolean;
    /** Number of upcoming trips behind the link; hidden when zero. */
    upcomingCount?: number;
    /** Number of things waiting for the user's answer; also a dot on the collapsed sidebar, hidden when zero. */
    waitingCount?: number;
};
