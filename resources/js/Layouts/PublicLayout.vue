<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AppIcon from '@/Components/AppIcon.vue';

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
    return value === 'operational' ? 'All systems operational' : value === 'degraded' ? 'Degraded performance' : 'Service disruption';
}
</script>

<template>
    <div class="min-h-screen bg-slate-50">
        <header class="border-b border-slate-200 bg-white">
            <div class="mx-auto flex h-16 max-w-4xl items-center justify-between px-4 sm:px-6">
                <div class="flex items-center gap-2.5">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-600 text-white">
                        <AppIcon name="activity" class="h-4.5 w-4.5" />
                    </span>
                    <span class="text-[15px] font-semibold tracking-tight text-slate-900">{{ pageName }}</span>
                </div>
                <span class="text-[11.5px] text-slate-400">Live availability</span>
            </div>
        </header>

        <main class="mx-auto max-w-4xl px-4 py-10 sm:px-6">
            <div class="rounded-2xl border p-6 sm:p-8" :class="status === 'operational' ? 'border-emerald-200 bg-emerald-50' : status === 'degraded' ? 'border-amber-200 bg-amber-50' : 'border-red-200 bg-red-50'">
                <div class="flex items-start gap-4">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-white/70" :class="status === 'operational' ? 'text-emerald-600' : status === 'degraded' ? 'text-amber-600' : 'text-red-600'">
                        <AppIcon :name="status === 'operational' ? 'check' : 'alert'" class="h-5.5 w-5.5" />
                    </span>
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Current status</p>
                        <h1 class="mt-1 text-[22px] font-semibold tracking-tight text-slate-900">{{ statusLabel(status) }}</h1>
                        <p v-if="description" class="mt-2 max-w-xl text-[13px] leading-relaxed text-slate-600">{{ description }}</p>
                    </div>
                </div>
            </div>

            <section v-if="announcements.length" class="mt-6 space-y-3">
                <div
                    v-for="announcement in announcements"
                    :key="announcement.id"
                    class="rounded-2xl border border-sky-200 bg-sky-50 p-5"
                >
                    <div class="flex items-start gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white text-sky-600">
                            <AppIcon name="info" class="h-4.5 w-4.5" />
                        </span>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-[13px] font-semibold text-slate-900">{{ announcement.title }}</p>
                                <span class="rounded-full bg-white px-2 py-0.5 text-[10.5px] font-medium capitalize text-sky-700">{{ announcement.type }}</span>
                            </div>
                            <p class="mt-1.5 whitespace-pre-line text-[12.5px] leading-relaxed text-slate-600">{{ announcement.body }}</p>
                            <p v-if="announcement.ends_at" class="mt-2 text-[11px] text-slate-500">
                                Scheduled until {{ new Date(announcement.ends_at).toLocaleString() }}
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <section class="mt-6 rounded-2xl border border-slate-200 bg-white">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-[14px] font-semibold text-slate-900">Components</h2>
                </div>

                <ul v-if="monitors.length" class="divide-y divide-slate-100">
                    <li v-for="monitor in monitors" :key="monitor.id" class="flex items-center justify-between gap-4 px-5 py-4">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="h-2 w-2 shrink-0 rounded-full" :class="monitor.status === 'operational' ? 'bg-emerald-500' : monitor.status === 'degraded' ? 'bg-amber-500' : monitor.status === 'paused' ? 'bg-slate-400' : 'bg-red-500'" />
                            <div class="min-w-0">
                                <p class="truncate text-[13.5px] font-medium text-slate-900">{{ monitor.name }}</p>
                                <p class="text-[11.5px] text-slate-500">
                                    {{ monitor.status === 'operational' ? 'Operational' : monitor.status === 'degraded' ? 'Degraded' : monitor.status === 'paused' ? 'Paused' : 'Down' }}
                                </p>
                            </div>
                        </div>

                        <div v-if="showUptime" class="text-right">
                            <p class="text-[13px] font-semibold text-slate-900">{{ monitor.uptime === null ? '—' : `${monitor.uptime.toFixed(2)}%` }}</p>
                            <p class="text-[11px] text-slate-500">90-day uptime</p>
                        </div>
                    </li>
                </ul>

                <p v-else class="px-5 py-10 text-center text-[13px] text-slate-500">No components are published on this status page yet.</p>
            </section>

            <section v-if="showIncidents" class="mt-6 rounded-2xl border border-slate-200 bg-white">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-[14px] font-semibold text-slate-900">Incident history</h2>
                    <p class="mt-0.5 text-[12px] text-slate-500">Last 30 days</p>
                </div>

                <ul v-if="incidents.length" class="divide-y divide-slate-100">
                    <li v-for="incident in incidents" :key="incident.id" class="px-5 py-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full px-2 py-0.5 text-[10.5px] font-medium" :class="incident.resolved_at ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700'">
                                {{ incident.resolved_at ? 'Resolved' : 'Ongoing' }}
                            </span>
                            <p class="text-[13px] font-medium text-slate-900">{{ incident.monitor_name }}</p>
                            <span class="text-[11.5px] text-slate-400">· {{ incident.duration }}</span>
                        </div>
                        <p class="mt-1 text-[12px] text-slate-500">
                            {{ new Date(incident.started_at).toLocaleString() }}
                            <template v-if="incident.resolved_at"> — resolved {{ new Date(incident.resolved_at).toLocaleString() }}</template>
                        </p>
                    </li>
                </ul>

                <p v-else class="px-5 py-10 text-center text-[13px] text-slate-500">No incidents reported in the last 30 days.</p>
            </section>

            <footer class="mt-10 flex items-center justify-between border-t border-slate-200 pt-5 text-[11.5px] text-slate-500">
                <span>Last updated {{ new Date(updatedAt).toLocaleString() }}</span>
                <Link href="/" class="flex items-center gap-1.5 font-medium text-slate-600 hover:text-slate-900">
                    <AppIcon name="activity" class="h-3.5 w-3.5" />
                    Powered by PulseWatch
                </Link>
            </footer>
        </main>
    </div>
</template>
