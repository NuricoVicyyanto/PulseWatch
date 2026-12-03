<script setup lang="ts">
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import AppIcon from '@/Components/AppIcon.vue';
import EmptyState from '@/Components/EmptyState.vue';
import MetricCard from '@/Components/MetricCard.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import type { HealthStatus, OverviewStats } from '@/types';

const props = defineProps<{
    health: HealthStatus;
    stats: OverviewStats;
    recentChecks: unknown[];
}>();

const healthLabel = computed(() => (props.health.status === 'ok' ? 'All systems operational' : 'Degraded performance'));

const checkEntries = computed(() => Object.entries(props.health.checks));

const uptime = computed(() =>
    props.stats.uptime === null ? '—' : `${props.stats.uptime.toFixed(2)}%`,
);

const averageResponse = computed(() =>
    props.stats.avg_response_ms === null ? '—' : `${Math.round(props.stats.avg_response_ms)} ms`,
);

const setupSteps = [
    {
        title: 'Create a monitor',
        description: 'Add a website or REST endpoint, set its interval and expected response.',
        done: false,
    },
    {
        title: 'Configure alerting',
        description: 'Connect email or Telegram and choose who receives incident alerts.',
        done: false,
    },
    {
        title: 'Publish a status page',
        description: 'Share live availability with customers using a public, read-only page.',
        done: false,
    },
];
</script>

<template>
    <Head title="Overview" />

    <AppLayout>
        <PageHeader
            title="Overview"
            description="Service reliability at a glance — availability, incidents and response times across your workspace."
        >
            <template #actions>
                <button
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-brand-600 px-3.5 py-2 text-[13px] font-medium text-white shadow-xs hover:bg-brand-700 pw-focus"
                    disabled
                    title="Monitor creation arrives in Phase 3"
                >
                    <AppIcon name="plus" class="h-4 w-4" />
                    New monitor
                </button>
            </template>
        </PageHeader>

        <section
            class="mt-6 flex flex-col gap-3 rounded-xl border px-4 py-3.5 sm:flex-row sm:items-center sm:justify-between"
            :class="
                health.status === 'ok'
                    ? 'border-emerald-200 bg-emerald-50/60'
                    : 'border-amber-200 bg-amber-50/60'
            "
        >
            <div class="flex items-center gap-3">
                <span
                    class="flex h-8 w-8 items-center justify-center rounded-lg"
                    :class="health.status === 'ok' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'"
                >
                    <AppIcon :name="health.status === 'ok' ? 'check' : 'alert'" class="h-4.5 w-4.5" />
                </span>
                <div>
                    <p class="text-[13px] font-semibold text-slate-900">{{ healthLabel }}</p>
                    <p class="text-[12px] text-slate-600">
                        Platform infrastructure checks updated just now.
                    </p>
                </div>
            </div>
            <a
                href="/health"
                target="_blank"
                rel="noreferrer"
                class="text-[12px] font-medium text-slate-700 underline decoration-slate-300 underline-offset-4 hover:text-slate-900"
            >
                View health details
            </a>
        </section>

        <section class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <MetricCard
                label="Total monitors"
                :value="stats.monitors"
                icon="monitor"
                tone="neutral"
                hint="No monitors configured yet"
            />
            <MetricCard
                label="Operational"
                :value="stats.operational"
                icon="check"
                tone="success"
                hint="Endpoints responding as expected"
            />
            <MetricCard
                label="Active incidents"
                :value="stats.incidents"
                icon="alert"
                tone="danger"
                hint="No unresolved incidents"
            />
            <MetricCard
                label="30-day uptime"
                :value="uptime"
                icon="activity"
                tone="neutral"
                hint="Requires 24h of monitoring data"
            />
        </section>

        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            <section class="pw-card lg:col-span-2">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                    <div>
                        <h2 class="text-[14px] font-semibold text-slate-900">Recent monitoring activity</h2>
                        <p class="mt-0.5 text-[12px] text-slate-500">Latest checks across every monitor.</p>
                    </div>
                    <span class="text-[12px] font-medium text-slate-400">Last 24 hours</span>
                </div>

                <EmptyState
                    title="No checks recorded yet"
                    description="Once you add a monitor, PulseWatch will run checks on its schedule and stream the results here."
                    icon="activity"
                >
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-[12.5px] font-medium text-slate-700 hover:bg-slate-50"
                        disabled
                    >
                        <AppIcon name="plus" class="h-4 w-4" />
                        Add your first monitor
                    </button>
                </EmptyState>
            </section>

            <section class="pw-card">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-[14px] font-semibold text-slate-900">Infrastructure</h2>
                    <p class="mt-0.5 text-[12px] text-slate-500">Native services backing this instance.</p>
                </div>

                <ul class="divide-y divide-slate-100">
                    <li
                        v-for="[key, check] in checkEntries"
                        :key="key"
                        class="flex items-start justify-between gap-3 px-5 py-3.5"
                    >
                        <div class="flex items-start gap-3">
                            <span
                                class="mt-0.5 flex h-8 w-8 items-center justify-center rounded-lg"
                                :class="check.status === 'ok' ? 'bg-slate-50 text-slate-500' : 'bg-red-50 text-red-600'"
                            >
                                <AppIcon name="server" class="h-4 w-4" />
                            </span>
                            <div>
                                <p class="text-[13px] font-medium capitalize text-slate-900">
                                    {{ key === 'database' ? 'PostgreSQL' : 'Redis' }}
                                </p>
                                <p class="mt-0.5 text-[12px] text-slate-500">
                                    {{ check.latency_ms === null ? check.message : `${check.latency_ms} ms round-trip` }}
                                </p>
                            </div>
                        </div>
                        <StatusBadge :status="check.status === 'ok' ? 'operational' : 'down'" />
                    </li>
                </ul>

                <div class="border-t border-slate-200 px-5 py-3.5">
                    <p class="text-[12px] text-slate-500">
                        Average response
                        <span class="font-medium text-slate-900">{{ averageResponse }}</span>
                    </p>
                </div>
            </section>
        </div>

        <section class="mt-6 pw-card">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-[14px] font-semibold text-slate-900">Getting started</h2>
                <p class="mt-0.5 text-[12px] text-slate-500">Three steps to your first production monitor.</p>
            </div>

            <ol class="grid divide-y divide-slate-100 sm:grid-cols-3 sm:divide-x sm:divide-y-0">
                <li v-for="(step, index) in setupSteps" :key="step.title" class="p-5">
                    <div class="flex items-center gap-2.5">
                        <span
                            class="flex h-6 w-6 items-center justify-center rounded-full border text-[11px] font-semibold"
                            :class="
                                step.done
                                    ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                    : 'border-slate-200 bg-slate-50 text-slate-500'
                            "
                        >
                            {{ index + 1 }}
                        </span>
                        <h3 class="text-[13px] font-semibold text-slate-900">{{ step.title }}</h3>
                    </div>
                    <p class="mt-2 text-[12.5px] leading-relaxed text-slate-500">{{ step.description }}</p>
                </li>
            </ol>
        </section>
    </AppLayout>
</template>
