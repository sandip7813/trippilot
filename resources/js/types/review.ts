export type TravelerRating = {
    average: number;
    count: number;
};

export type TravelerReview = {
    id: string;
    rating: number;
    comment: string | null;
    reply: string | null;
    role_label: string;
    created_at: string | null;
    reviewer: { name: string; avatar: string | null };
    trip: { id: string; title: string } | null;
    can_reply: boolean;
    can_report: boolean;
    is_reported: boolean;
};
