export function formatDateTime(value: string | null | undefined): string {
    if (!value) {
        return '-';
    }

    return new Intl.DateTimeFormat('en', {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(new Date(value));
}

export function formatDate(value: string | null | undefined): string {
    if (!value) {
        return '-';
    }

    return new Intl.DateTimeFormat('en', { dateStyle: 'medium' }).format(new Date(value));
}

export function relativeTime(value: string | null | undefined): string {
    if (!value) {
        return 'Never';
    }

    const target = new Date(value).getTime();
    const diff = Math.round((target - Date.now()) / 1000);
    const abs = Math.abs(diff);

    if (abs < 45) {
        return diff >= 0 ? 'in a few seconds' : 'just now';
    }

    const divisions: Array<[number, Intl.RelativeTimeFormatUnit]> = [
        [60, 'second'],
        [60, 'minute'],
        [24, 'hour'],
        [7, 'day'],
        [4.34524, 'week'],
        [12, 'month'],
        [Number.POSITIVE_INFINITY, 'year'],
    ];

    const formatter = new Intl.RelativeTimeFormat('en', { numeric: 'auto' });
    let duration = diff;

    for (const [amount, unit] of divisions) {
        if (Math.abs(duration) < amount) {
            return formatter.format(Math.round(duration), unit);
        }

        duration /= amount;
    }

    return 'unknown';
}

export function formatMs(value: number | null | undefined): string {
    if (value === null || value === undefined) {
        return '-';
    }

    return `${Math.round(value)} ms`;
}

export function formatPercent(value: number | null | undefined, digits = 2): string {
    if (value === null || value === undefined) {
        return '-';
    }

    return `${value.toFixed(digits)}%`;
}

export function statusLabel(status: string): string {
    const labels: Record<string, string> = {
        operational: 'Operational',
        degraded: 'Degraded',
        down: 'Down',
        recovering: 'Recovering',
        paused: 'Paused',
        maintenance: 'Maintenance',
        resolved: 'Resolved',
        active: 'Active',
        pending: 'Pending',
        sent: 'Sent',
        failed: 'Failed',
    };

    return labels[status] ?? status;
}

export function statusTone(status: string): 'operational' | 'degraded' | 'down' | 'recovering' | 'paused' | 'maintenance' {
    if (['operational', 'resolved', 'sent'].includes(status)) {
        return 'operational';
    }

    if (status === 'degraded') {
        return 'degraded';
    }

    if (status === 'maintenance') {
        return 'maintenance';
    }

    if (['down', 'failed'].includes(status)) {
        return 'down';
    }

    if (status === 'recovering') {
        return 'recovering';
    }

    return 'paused';
}

export function daysUntil(value: string | null | undefined): number | null {
    if (!value) {
        return null;
    }

    return Math.ceil((new Date(value).getTime() - Date.now()) / 86_400_000);
}

export function copyToClipboard(value: string): Promise<void> {
    return navigator.clipboard.writeText(value);
}
