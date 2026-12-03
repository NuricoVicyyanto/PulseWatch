<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import AppIcon from '@/Components/AppIcon.vue';
import EmptyState from '@/Components/EmptyState.vue';
import LineChart from '@/Components/LineChart.vue';
import MetricCard from '@/Components/MetricCard.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import type { HealthStatus, OverviewStats, SeriesPoint, SharedData } from '@/types';
import { formatMs, formatPercent, relativeTime, statusTone } from '@/lib/format';
import { usePage } from '@inertiajs/vue3';

const props = defineProps<{
    health: HealthStatus;
    stats: OverviewStats;
    recentResults: Array<{
        id: string;
        monitor_id: string;
        monitor_name: string | null;
        status: string;
        status_code: number | null;
        response_time_ms: number | null;
        checked_at: string;
    }>;
    activeIncidents: Array<{ id: string; monitor_name: string | null; status: string; started_at: string; duration: string }>;
    series: SeriesPoint[];
    onboarding: { has_monitors: boolean; has_alerts: boolean; has_status_page: boolean };
    workspace: { name: string; slug: string };
}>();

const page = usePage<SharedData>();
const slug = computed(() => page.props.currentWorkspace?.slug ?? props.workspace.slug);

const healthLabel = computed(() => (props.health.status === 'ok' ? 'All systems operational' : 'Infrastructure degraded'));
const checkEntries = computed(() => Object.entries(props.health.checks));

const uptimeSeries = computed(() => props.series.map((point) => ({ date: point.date, value: point.uptime })));
const responseSeries = computed(() => props.series.map((point) => ({ date: point.date, value: point.avg_response_ms })));

const uptime = computed(() => formatPercent(props.stats.uptime));
const averageResponse = computed(() => formatMs(props.stats.avg_response_ms));
</script>

<template>
    <Head title="Overview" />

    <AppLayout>
        <PageHeader
            title="Overview"
            description="Availability, incidents and latency."
        >
            <template #actions>
                <Link :href="`/workspaces/${slug}/monitors/create`" class="pw-btn-primary">
                    <AppIcon name="plus" class="h-4 w-4" />
                    New monitor
                </Link>
            </template>
        </PageHeader>

        <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-4">
            <div class="flex items-center gap-2 text-[12.5px] text-slate-600">
                <span class="h-1.5 w-1.5 rounded-full" :class="health.status === 'ok' ? 'bg-emerald-500' : 'bg-amber-500'" />
                {{ healthLabel }}
            </div>
            <Link :href="`/workspaces/${slug}/analytics`" class="text-[12px] font-medium text-slate-500 hover:text-slate-800">
                Analytics
            </Link>
        </div>

        <section v-if="!onboarding.has_monitors" class="mt-6 rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-[14px] font-semibold text-slate-900">Set up your workspace</h2>
            <p class="mt-1 text-[12.5px] text-slate-500">Three steps to start monitoring.</p>

            <ol class="mt-4 grid gap-3 sm:grid-cols-3">
                <li class="rounded-lg border border-slate-200 p-3.5">
                    <p class="text-[12px] font-medium text-slate-900">1. Add a monitor</p>
                    <p class="mt-1 text-[11.5px] text-slate-500">A website or API to check.</p>
                    <Link :href="`/workspaces/${slug}/monitors/create`" class="mt-3 inline-flex text-[12px] font-medium text-brand-700 hover:text-brand-800">
                        Create monitor
                    </Link>
                </li>
                <li class="rounded-lg border border-slate-200 p-3.5">
                    <p class="text-[12px] font-medium text-slate-900">2. Set alerts</p>
                    <p class="mt-1 text-[11.5px] text-slate-500">Email, Telegram or webhook.</p>
                    <Link :href="`/workspaces/${slug}/notifications`" class="mt-3 inline-flex text-[12px] font-medium text-brand-700 hover:text-brand-800">
                        Open notifications
                    </Link>
                </li>
                <li class="rounded-lg border border-slate-200 p-3.5">
                    <p class="text-[12px] font-medium text-slate-900">3. Publish status</p>
                    <p class="mt-1 text-[11.5px] text-slate-500">Share uptime with customers.</p>
                    <Link :href="`/workspaces/${slug}/status-pages/create`" class="mt-3 inline-flex text-[12px] font-medium text-brand-700 hover:text-brand-800">
                        Create status page
                    </Link>
                </li>
            </ol>
        </section>

        <section class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <MetricCard label="Total monitors" :value="stats.monitors" icon="monitor" tone="neutral" :hint="`${stats.paused} paused`" />
            <MetricCard label="Operational" :value="stats.operational" icon="check" tone="success" :hint="`${stats.down} down`" />
            <MetricCard label="Active incidents" :value="stats.incidents" icon="alert" :tone="stats.incidents > 0 ? 'danger' : 'neutral'" hint="Unresolved" />
            <MetricCard label="30-day uptime" :value="uptime" icon="activity" tone="neutral" :hint="`${stats.checks.toLocaleString()} checks · avg ${averageResponse}`" />
        </section>

        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            <section class="pw-card p-5 lg:col-span-2">
                <div class="flex items-start justify-between">
                    <div>
                        <h2 class="text-[14px] font-semibold text-slate-900">Uptime · last 14 days</h2>
                        <p class="mt-0.5 text-[12px] text-slate-500">Successful checks per day.</p>
                    </div>
                    <span class="text-[11px] font-medium text-slate-400">30d: {{ uptime }}</span>
                </div>

                <div class="mt-4">
                    <LineChart :data="uptimeSeries" suffix="%" :min="0" :max="100" :height="200" />
                </div>
            </section>

            <section class="pw-card">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                    <div>
                        <h2 class="text-[14px] font-semibold text-slate-900">Active incidents</h2>
                        <p class="mt-0.5 text-[12px] text-slate-500">Unresolved.</p>
                    </div>
                    <Link :href="`/workspaces/${slug}/incidents`" class="text-[12px] font-medium text-brand-700 hover:text-brand-800">All</Link>
                </div>

                <ul v-if="activeIncidents.length" class="divide-y divide-slate-100">
                    <li v-for="incident in activeIncidents" :key="incident.id" class="px-5 py-3.5">
                        <Link :href="`/workspaces/${slug}/incidents/${incident.id}`" class="group flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate text-[13px] font-medium text-slate-900 group-hover:text-brand-700">{{ incident.monitor_name }}</p>
                                <p class="mt-0.5 text-[11.5px] text-slate-500">Ongoing for {{ incident.duration }}</p>
                            </div>
                            <StatusBadge :status="statusTone(incident.status)" :label="incident.status" />
                        </Link>
                    </li>
                </ul>

                <div v-else class="px-5 py-8 text-center">
                    <p class="text-[12.5px] font-medium text-slate-900">No active incidents</p>
                    <p class="mt-1 text-[11.5px] text-slate-500">{{ stats.monitors === 0 ? 'Add a monitor to start checking.' : 'All monitors healthy.' }}</p>
                </div>
            </section>
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            <section class="pw-card lg:col-span-2">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                    <div>
                        <h2 class="text-[14px] font-semibold text-slate-900">Recent activity</h2>
                        <p class="mt-0.5 text-[12px] text-slate-500">Latest checks.</p>
                    </div>
                    <Link :href="`/workspaces/${slug}/monitors`" class="text-[12px] font-medium text-brand-700 hover:text-brand-800">Monitors</Link>
                </div>

                <div v-if="recentResults.length" class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-slate-50/70">
                            <tr>
                                <th class="pw-th">Monitor</th>
                                <th class="pw-th">Status</th>
                                <th class="pw-th">Code</th>
                                <th class="pw-th">Response</th>
                                <th class="pw-th text-right">Checked</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="result in recentResults" :key="result.id" class="hover:bg-slate-50/60">
                                <td class="pw-td">
                                    <Link :href="`/workspaces/${slug}/monitors/${result.monitor_id}`" class="font-medium text-slate-900 hover:text-brand-700">
                                        {{ result.monitor_name }}
                                    </Link>
                                </td>
                                <td class="pw-td"><StatusBadge :status="statusTone(result.status)" /></td>
                                <td class="pw-td font-mono text-[12px]">{{ result.status_code ?? '-' }}</td>
                                <td class="pw-td">{{ formatMs(result.response_time_ms) }}</td>
                                <td class="pw-td text-right text-[12px] text-slate-500">{{ relativeTime(result.checked_at) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <EmptyState v-else title="No checks yet" description="Add a monitor to start collecting data." icon="activity">
                    <Link :href="`/workspaces/${slug}/monitors/create`" class="pw-btn-secondary">
                        <AppIcon name="plus" class="h-4 w-4" />
                        Add your first monitor
                    </Link>
                </EmptyState>
            </section>

            <div class="space-y-6">
                <section class="pw-card p-5">
                    <div class="flex items-start justify-between">
                        <div>
                            <h2 class="text-[14px] font-semibold text-slate-900">Response time</h2>
                            <p class="mt-0.5 text-[12px] text-slate-500">Daily average, last 14 days.</p>
                        </div>
                        <span class="text-[12px] font-medium text-slate-900">{{ averageResponse }}</span>
                    </div>
                    <div class="mt-4">
                        <LineChart :data="responseSeries" color="#64748b" suffix=" ms" :height="150" />
                    </div>
                </section>

                <section class="pw-card">
                    <div class="border-b border-slate-200 px-5 py-4">
                        <h2 class="text-[14px] font-semibold text-slate-900">Infrastructure</h2>
                        <p class="mt-0.5 text-[12px] text-slate-500">Native services.</p>
                    </div>
                    <ul class="divide-y divide-slate-100">
                        <li v-for="[key, check] in checkEntries" :key="key" class="flex items-center justify-between gap-3 px-5 py-3">
                            <div>
                                <p class="text-[12.5px] font-medium text-slate-900">{{ key === 'database' ? 'PostgreSQL' : 'Redis' }}</p>
                                <p class="text-[11px] text-slate-500">{{ check.latency_ms === null ? 'Unavailable' : `${check.latency_ms} ms` }}</p>
                            </div>
                            <StatusBadge :status="check.status === 'ok' ? 'operational' : 'down'" />
                        </li>
                    </ul>
                </section>
            </div>
        </div>
    </AppLayout>
</template>
