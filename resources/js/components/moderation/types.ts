export type Tab = 'komentar' | 'laporan' | 'hukuman' | 'kata' | 'log' | 'pengaturan';
export type CommentStatus = 'visible' | 'pending_review' | 'hidden';
export type TermAction = 'block' | 'flag';

export interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

export interface Author {
    id: number;
    name: string;
    email: string | null;
}

export interface MatchedTerm {
    id: number | null;
    term: string;
    match_type: string;
    category: string;
    action: TermAction;
}

export interface AdminComment {
    id: number;
    body: string;
    status: CommentStatus;
    moderation_flags: MatchedTerm[];
    hidden_reason: string | null;
    observation_id: number;
    created_at: string | null;
    author: Author;
}

export interface ReportedComment {
    id: number;
    body: string;
    status: CommentStatus;
    deleted: boolean;
    observation_id: number;
    created_at: string | null;
    author: Author;
    reports: { id: number; reason: string; details: string | null; reporter_name: string }[];
}

export interface Restriction {
    id: number;
    type: 'mute' | 'ban';
    reason: string;
    ends_at: string | null;
    created_at: string | null;
    is_active: boolean;
    lifted: boolean;
    created_by: string | null;
    lifted_by: string | null;
    user: Author;
}

export interface Term {
    id: number;
    term: string;
    match_type: string;
    category: string;
    action: TermAction;
    is_active: boolean;
    notes: string | null;
}

export interface EventRow {
    id: number;
    decision: string;
    matched_terms: MatchedTerm[];
    content_excerpt: string;
    observation_id: number | null;
    created_at: string | null;
    user_id: number;
    user_name: string;
}

export interface Settings {
    auto_enabled: number;
    window_days: number;
    mute_threshold: number;
    mute_hours: number;
    ban_threshold: number;
    ban_days: number;
    repeat_ban_days: number;
    permanent_ban_after: number;
    report_threshold: number;
}

export interface Target {
    id: number;
    name: string;
}
