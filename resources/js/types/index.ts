export interface User {
    id: string;
    name: string;
    email: string;
    email_verified_at: string | null;
    is_admin: boolean;
}

export interface WorkspaceSummary {
    id: string;
    name: string;
    slug: string;
    role: string | null;
}

export interface CurrentWorkspace {
    id: string;
    name: string;
    slug: string;
    role: string;
    plan: {
        id: string;
        name: string;
        max_monitors: number;
        min_interval_minutes: number;
    };
    monitors_used: number;
    monitors_limit: number;
}

export interface SharedData {
    appName: string;
    environment: string;
    auth: {
        user: User | null;
        workspaces: WorkspaceSummary[];
    };
    currentWorkspace: CurrentWorkspace | null;
    flash: {
        success: string | null;
        error: string | null;
        agent_token?: string | null;
    };
    [key: string]: unknown;
}

export interface HealthCheck {
    status: 'ok' | 'failed';
    message: string;
    latency_ms: number | null;
}

export interface HealthStatus {
    status: 'ok' | 'degraded';
    checks: Record<string, HealthCheck>;
}

export interface OverviewStats {
    monitors: number;
    operational: number;
    down: number;
    paused: number;
    incidents: number;
    uptime: number | null;
    avg_response_ms: number | null;
    checks: number;
    range_days: number;
}

export interface SeriesPoint {
    date: string;
    uptime: number | null;
    checks: number;
    avg_response_ms: number | null;
}

export interface PaginatorLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface Paginator<T> {
    data: T[];
    links: PaginatorLink[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
    per_page: number;
}
