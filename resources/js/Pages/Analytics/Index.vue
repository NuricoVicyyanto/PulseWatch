<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import AppIcon from '@/Components/AppIcon.vue';
import BarChart from '@/Components/BarChart.vue';
import LineChart from '@/Components/LineChart.vue';
import MetricCard from '@/Components/MetricCard.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import type { OverviewStats, SeriesPoint, SharedData } from '@/types';
import { formatMs, formatPercent, statusTone } from '@/lib/format';

const props = defineProps<{
    range: number;
    overview: OverviewStats;
    series: SeriesPoint[];
    breakdown: Array<{ id: string; name: string; status: string; uptime: number | null; avg_response_ms: number | null; checks: number }>;
    incidents: Array<{ date: string; count: number }>;
}>();

const page = usePage<SharedData>();
const slug = computed(() => page.props.currentWorkspace?.slug ?? '');
const uptimeSeries = computed(() => props.series.map((point) => ({ date: point.date, value: point.uptime })));
const responseSeries = computed(() => props.series.map((point) => ({ date: point.date, value: point.avg_response_ms })));
</script>

<template>
    <Head title="Analytics" />

    <AppLayout>
        <PageHeader title="Analytics" description="Uptime, latency and incident trends for this workspace.">
            <template #actions>
                <div class="flex items-center rounded-lg border border-slate-200 bg-white p-0.5">
                    <Link
                        v-for="option in [7, 30, 90]"
                        :key="option"
                        :href="`/workspaces/${slug}/analytics?range=${option}`"
                        preserve-scroll
                        class="rounded-md px-2.5 py-1.5 text-[12px] font-medium"
                        :class="range === option ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-50'"
                    >
                        {{ option }}d
                    </Link>
                </div>
            </template>
        </PageHeader>

        <section class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <MetricCard label="Uptime" :value="formatPercent(overview.uptime)" icon="activity" tone="success" :hint="`${overview.checks.toLocaleString()} checks`" />
            <MetricCard label="Avg response" :value="formatMs(overview.avg_response_ms)" icon="chart" tone="neutral" hint="Across all monitors" />
            <MetricCard label="Active incidents" :value="overview.incidents" icon="alert" :tone="overview.incidents > 0 ? 'danger' : 'neutral'" hint="Unresolved right now" />
            <MetricCard label="Down monitors" :value="overview.down" icon="monitor" :tone="overview.down > 0 ? 'danger' : 'neutral'" :hint="`${overview.operational} operational`" />
        </section>

        <div class="mt-6 grid gap-6 lg:grid-cols-2">
            <section class="pw-card p-5">
                <h2 class="text-[14px] font-semibold text-slate-900">Uptime history</h2>
                <p class="mt-0.5 text-[12px] text-slate-500">Daily availability percentage.</p>
                <div class="mt-4"><LineChart :data="uptimeSeries" suffix="%" :min="0" :max="100" /></div>
            </section>

            <section class="pw-card p-5">
                <h2 class="text-[14px] font-semibold text-slate-900">Response time</h2>
                <p class="mt-0.5 text-[12px] text-slate-500">Daily average latency.</p>
                <div class="mt-4"><LineChart :data="responseSeries" color="#0ea5e9" suffix=" ms" /></div>
            </section>
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            <section class="pw-card p-5">
                <h2 class="text-[14px] font-semibold text-slate-900">Incident frequency</h2>
                <p class="mt-0.5 text-[12px] text-slate-500">New incidents per day.</p>
                <div class="mt-4"><BarChart :data="incidents" /></div>
            </section>

            <section class="pw-card lg:col-span-2">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-[14px] font-semibold text-slate-900">Per-monitor availability</h2>
                    <p class="mt-0.5 text-[12px] text-slate-500">Last {{ range }} days.</p>
                </div>

                <div v-if="breakdown.length" class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-slate-50/70">
                            <tr>
                                <th class="pw-th">Monitor</th>
                                <th class="pw-th">Status</th>
                                <th class="pw-th">Uptime</th>
                                <th class="pw-th">Avg response</th>
                                <th class="pw-th text-right">Checks</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="row in breakdown" :key="row.id" class="hover:bg-slate-50/60">
                                <td class="pw-td">
                                    <Link :href="`/workspaces/${slug}/monitors/${row.id}`" class="font-medium text-slate-900 hover:text-brand-700">{{ row.name }}</Link>
                                </td>
                                <td class="pw-td"><StatusBadge :status="row.status === 'paused' ? 'paused' : statusTone(row.status)" /></td>
                                <td class="pw-td">{{ formatPercent(row.uptime) }}</td>
                                <td class="pw-td">{{ formatMs(row.avg_response_ms) }}</td>
                                <td class="pw-td text-right">{{ row.checks.toLocaleString() }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p v-else class="px-5 py-10 text-center text-[13px] text-slate-500">No monitors to analyse yet.</p>
            </section>
        </div>
    </AppLayout>
</template>
