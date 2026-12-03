export interface User {
    id: string;
    name: string;
    email: string;
}

export interface SharedData {
    appName: string;
    auth: {
        user: User | null;
    };
    flash: {
        success: string | null;
        error: string | null;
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
    incidents: number;
    uptime: number | null;
    avg_response_ms: number | null;
}
