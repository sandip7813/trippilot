export type AdminUserRoleOption = {
    value: 'user' | 'admin' | 'super_admin';
    label: string;
};

export type AdminUser = {
    id: number;
    name: string;
    avatar: string | null;
    email: string;
    role: AdminUserRoleOption['value'];
    role_label: string;
    email_verified_at: string | null;
    created_at: string | null;
    can_update_role: boolean;
    assignable_roles: AdminUserRoleOption[];
    is_self: boolean;
    uses_credits: boolean;
    credit_balance: number;
    can_grant_credits: boolean;
};

export type Paginated<T> = {
    data: T[];
    current_page: number;
    from: number | null;
    last_page: number;
    links: Array<{
        url: string | null;
        label: string;
        active: boolean;
    }>;
    path: string;
    per_page: number;
    to: number | null;
    total: number;
};

export type AdminTrip = {
    id: string;
    title: string;
    type: 'vacation' | 'road';
    type_label: string;
    status: 'draft' | 'planned' | 'archived';
    status_label: string;
    destination_label: string | null;
    start_date: string | null;
    end_date: string | null;
    created_at: string | null;
    owner: {
        id: number;
        name: string | null;
        email: string | null;
    };
    show_url: string;
};

export type ContactMessageStatus = 'new' | 'replied' | 'closed';

export type AdminContactMessageSummary = {
    id: number;
    reference: string;
    name: string;
    email: string;
    topic: string;
    topic_label: string;
    subject: string;
    status: ContactMessageStatus;
    status_label: string;
    created_at: string | null;
    replied_at: string | null;
};

export type AdminContactMessageListItem = AdminContactMessageSummary & {
    excerpt: string;
    replies_count: number;
};

export type AdminContactMessageReply = {
    id: number;
    body: string;
    author_name: string;
    created_at: string | null;
};

export type AdminContactMessage = AdminContactMessageSummary & {
    message: string;
    phone: string | null;
    is_registered: boolean;
    replies: AdminContactMessageReply[];
};

export type SeoPageItem = {
    key: string;
    label: string;
    path: string;
    title: string | null;
    description: string | null;
    default_title: string;
    default_description: string | null;
};
