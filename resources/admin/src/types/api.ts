// Admin API envelope and error shapes (docs/04, ADR 0004). Resource types come from
// ./generated.ts, which `php artisan typescript:transform` writes from PHP Data classes.
// The Laravel paginator types in generated.ts are not our envelope: use ApiPage instead.

export type ApiItem<T> = {
    data: T;
};

export type ApiPageMeta = {
    current_page: number;
    per_page: number;
    total: number;
    last_page: number;
};

export type ApiPageLinks = {
    prev: string | null;
    next: string | null;
};

export type ApiPage<T> = {
    data: T[];
    meta: ApiPageMeta;
    links: ApiPageLinks;
};

export type ApiErrorCode =
    | 'invalid_query'
    | 'unauthenticated'
    | 'session_expired'
    | 'forbidden'
    | 'privilege_escalation'
    | 'not_found'
    | 'method_not_allowed'
    | 'conflict'
    | 'edit_conflict'
    | 'csrf_token_mismatch'
    | 'validation_failed'
    | 'last_super_admin'
    | 'role_in_use'
    | 'locked'
    | 'password_confirmation_required'
    | 'two_factor_setup_required'
    | 'too_many_requests'
    | 'server_error';

export type ApiError = {
    message: string;
    code: ApiErrorCode;
    errors?: Record<string, string[]>;
    current_updated_at?: string;
};
