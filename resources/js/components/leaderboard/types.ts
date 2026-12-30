export interface Entry {
    rank: number;
    user_id: number;
    name: string;
    photos: number;
    points: number;
    is_me: boolean;
}

export interface MyPosition {
    rank: number | null;
    photos: number;
    points: number;
    total_points: number;
    visible: boolean;
}

export interface Board {
    period: string;
    period_label: string;
    is_current: boolean;
    periods: { value: string; label: string }[];
    entries: Entry[];
    participants: number;
    me: MyPosition | null;
}

export interface Winner {
    rank: number;
    user_id: number;
    name: string;
    email: string | null;
    photos: number;
    points: number;
    prize: string | null;
    sent_at: string | null;
}
