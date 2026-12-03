<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

defineProps<{
    pageName: string;
    description?: string | null;
    status: string;
    showUptime: boolean;
    showIncidents: boolean;
    monitors: Array<{ id: string; name: string; status: string; uptime: number | null; last_checked_at: string | null }>;
    incidents: Array<{ id: string; monitor_name: string | null; status: string; started_at: string; resolved_at: string | null; duration: string }>;
    announcements: Array<{ id: string; title: string; body: string; type: string; starts_at: string | null; ends_at: string | null }>;
    updatedAt: string;
}>();

function statusLabel(value: string): string {
    if (value === 'operational') {
        return 'All systems operational';
    }

    if (value === 'degraded') {
        return 'Degraded performance';
    }

    if (value === 'maintenance') {
        return 'Scheduled maintenance';
    }

    return 'Service disruption';
}

function monitorLabel(value: string): string {
    const labels: Record<string, string> = {
        operational: 'Operational',
        degraded: 'Degraded',
        paused: 'Paused',
        maintenance: 'Maintenance',
        down: 'Down',
        recovering: 'Recovering',
    };

    return labels[value] ?? 'Down';
}
</script>

<template>
    <div class="min-h-screen bg-slate-50">
        <header class="border-b border-slate-200 bg-white">
            <div class="mx-auto flex h-16 max-w-4xl items-center justify-between px-4 sm:px-6">
                <div class="flex items-center gap-2.5">
                    <img src="/brand/logo-mark.svg" class="h-8 w-8" alt="" />
                    <span class="text-[15px] font-semibold tracking-tight text-slate-900">{{ pageName }}</span>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-4xl px-4 py-10 sm:px-6">
            <div class="rounded-xl border border-slate-200 bg-white p-6 sm:p-8">
                <div class="flex items-center gap-2">
                    <span class="h-2 w-2 rounded-full" :class="status === 'operational' ? 'bg-emerald-500' : status === 'degraded' ? 'bg-amber-500' : status === 'maintenance' ? 'bg-sky-500' : 'bg-red-500'" />
                    <p class="text-[12px] font-medium text-slate-500">Current status</p>
                </div>
                <h1 class="mt-2 text-[22px] font-semibold tracking-tight text-slate-900">{{ statusLabel(status) }}</h1>
                <p v-if="description" class="mt-2 max-w-xl text-[13px] leading-relaxed text-slate-600">{{ description }}</p>
            </div>

            <section v-if="announcements.length" class="mt-6 space-y-3">
                <div
                    v-for="announcement in announcements"
                    :key="announcement.id"
                    class="rounded-xl border border-slate-200 bg-white p-5"
                >
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="text-[13px] font-semibold text-slate-900">{{ announcement.title }}</p>
                        <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10.5px] font-medium capitalize text-slate-600">{{ announcement.type }}</span>
                    </div>
                    <p class="mt-1.5 whitespace-pre-line text-[12.5px] leading-relaxed text-slate-600">{{ announcement.body }}</p>
                    <p v-if="announcement.ends_at" class="mt-2 text-[11px] text-slate-500">
                        Until {{ new Date(announcement.ends_at).toLocaleString() }}
                    </p>
                </div>
            </section>

            <section class="mt-6 rounded-xl border border-slate-200 bg-white">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-[14px] font-semibold text-slate-900">Components</h2>
                </div>

                <ul v-if="monitors.length" class="divide-y divide-slate-100">
                    <li v-for="monitor in monitors" :key="monitor.id" class="flex items-center justify-between gap-4 px-5 py-4">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="h-2 w-2 shrink-0 rounded-full" :class="monitor.status === 'operational' ? 'bg-emerald-500' : monitor.status === 'degraded' ? 'bg-amber-500' : monitor.status === 'maintenance' ? 'bg-sky-500' : monitor.status === 'paused' ? 'bg-slate-400' : 'bg-red-500'" />
                            <div class="min-w-0">
                                <p class="truncate text-[13.5px] font-medium text-slate-900">{{ monitor.name }}</p>
                                <p class="text-[11.5px] text-slate-500">
                                    {{ monitorLabel(monitor.status) }}
                                </p>
                            </div>
                        </div>

                        <div v-if="showUptime" class="text-right">
                            <p class="text-[13px] font-semibold text-slate-900">{{ monitor.uptime === null ? '-' : `${monitor.uptime.toFixed(2)}%` }}</p>
                            <p class="text-[11px] text-slate-500">90-day uptime</p>
                        </div>
                    </li>
                </ul>

                <p v-else class="px-5 py-10 text-center text-[13px] text-slate-500">No components yet.</p>
            </section>

            <section v-if="showIncidents" class="mt-6 rounded-xl border border-slate-200 bg-white">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-[14px] font-semibold text-slate-900">Incident history</h2>
                    <p class="mt-0.5 text-[12px] text-slate-500">Last 30 days</p>
                </div>

                <ul v-if="incidents.length" class="divide-y divide-slate-100">
                    <li v-for="incident in incidents" :key="incident.id" class="px-5 py-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 text-[11px] font-medium" :class="incident.resolved_at ? 'text-emerald-700' : 'text-red-700'">
                                <span class="h-1.5 w-1.5 rounded-full" :class="incident.resolved_at ? 'bg-emerald-500' : 'bg-red-500'" />
                                {{ incident.resolved_at ? 'Resolved' : 'Ongoing' }}
                            </span>
                            <p class="text-[13px] font-medium text-slate-900">{{ incident.monitor_name }}</p>
                            <span class="text-[11.5px] text-slate-400">· {{ incident.duration }}</span>
                        </div>
                        <p class="mt-1 text-[12px] text-slate-500">
                            {{ new Date(incident.started_at).toLocaleString() }}
                            <template v-if="incident.resolved_at">, resolved {{ new Date(incident.resolved_at).toLocaleString() }}</template>
                        </p>
                    </li>
                </ul>

                <p v-else class="px-5 py-10 text-center text-[13px] text-slate-500">No incidents in the last 30 days.</p>
            </section>

            <footer class="mt-10 flex items-center justify-between border-t border-slate-200 pt-5 text-[11.5px] text-slate-500">
                <span>Last updated {{ new Date(updatedAt).toLocaleString() }}</span>
                <Link href="/" class="font-medium text-slate-600 hover:text-slate-900">PulseWatch</Link>
            </footer>
        </main>
    </div>
</template>
