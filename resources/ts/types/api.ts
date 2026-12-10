export interface ApiSuccessResponse<T = unknown> {
    success: true;
    message: string;
    data: T;
}

export interface ApiErrorResponse {
    success: false;
    message: string;
    code?: string;
    errors?: Record<string, string[]>;
}

export interface PaginationMeta {
    current_page: number;
    from: number | null;
    last_page: number;
    per_page: number;
    to: number | null;
    total: number;
}

export interface PaginatedResponse<T> {
    success: true;
    message: string;
    data: T[];
    meta: PaginationMeta;
    links?: {
        first: string | null;
        last: string | null;
        prev: string | null;
        next: string | null;
    };
}

export interface AuthUser {
    id: number;
    name: string;
    name_bn?: string | null;
    phone: string;
    email: string | null;
    login_id: string | null;
    is_active: boolean;
    must_change_password: boolean;
    roles: string[];
    permissions: string[];
}

export type AppLocale = 'bn' | 'en';

export type AuditTone = 'neutral' | 'success' | 'warning' | 'danger' | 'info';

export interface AuditActivityItem {
    id: number;
    event: string;
    title: string;
    title_bn: string;
    detail: string | null;
    detail_bn: string | null;
    actor_label: string;
    actor_label_bn: string;
    tone: AuditTone;
    actor?: {
        id: number;
        name: string;
        name_bn?: string | null;
        phone?: string | null;
    } | null;
    reason: string | null;
    ip_address?: string | null;
    created_at: string;
}
