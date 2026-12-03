<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import AppIcon from '@/Components/AppIcon.vue';
import EmptyState from '@/Components/EmptyState.vue';
import PageHeader from '@/Components/PageHeader.vue';
import Pagination from '@/Components/Pagination.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import type { Paginator, SharedData } from '@/types';
import { formatDateTime, statusTone } from '@/lib/format';

interface IncidentRow {
    id: string;
    monitor_id: string;
    monitor_name: string | null;
    status: string;
    severity: string;
    started_at: string;
    resolved_at: string | null;
    duration: string;
    failure_count: number;
}

const props = defineProps<{
    incidents: Paginator<IncidentRow>;
    filters: { status: string };
    counts: { active: number; resolved: number };
}>();

const page = usePage<SharedData>();
const slug = computed(() => page.props.currentWorkspace?.slug ?? '');

const tabs = computed(() => [
    { key: 'all', label: 'All incidents', count: props.counts.active + props.counts.resolved },
    { key: 'active', label: 'Active', count: props.counts.active },
    { key: 'resolved', label: 'Resolved', count: props.counts.resolved },
]);

function setStatus(status: string): void {
    router.get(`/workspaces/${slug.value}/incidents`, { status }, { preserveState: true, preserveScroll: true, replace: true });
}

const severityTone: Record<string, string> = {
    minor: 'bg-slate-100 text-slate-600',
    major: 'bg-amber-50 text-amber-700',
    critical: 'bg-red-50 text-red-700',
};
</script>

<template>
    <Head title="Incidents" />

    <AppLayout>
        <PageHeader title="Incidents" description="Automatically detected failures, recovery progress and resolution history." />

        <section class="mt-6 pw-card overflow-hidden">
            <div class="flex items-center gap-1 border-b border-slate-200 p-3">
                <button
                    v-for="tab in tabs"
                    :key="tab.key"
                    type="button"
                    class="rounded-md px-3 py-1.5 text-[12px] font-medium transition-colors"
                    :class="filters.status === tab.key ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100'"
                    @click="setStatus(tab.key)"
                >
                    {{ tab.label }}
                    <span class="ml-1 text-[11px]" :class="filters.status === tab.key ? 'text-slate-300' : 'text-slate-400'">{{ tab.count }}</span>
                </button>
            </div>

            <div v-if="incidents.data.length" class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-slate-50/70">
                        <tr>
                            <th class="pw-th">Monitor</th>
                            <th class="pw-th">Status</th>
                            <th class="pw-th">Severity</th>
                            <th class="pw-th">Started</th>
                            <th class="pw-th">Duration</th>
                            <th class="pw-th">Failures</th>
                            <th class="pw-th"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="incident in incidents.data" :key="incident.id" class="hover:bg-slate-50/60">
                            <td class="pw-td">
                                <Link :href="`/workspaces/${slug}/incidents/${incident.id}`" class="font-medium text-slate-900 hover:text-brand-700">
                                    {{ incident.monitor_name }}
                                </Link>
                            </td>
                            <td class="pw-td">
                                <StatusBadge :status="incident.resolved_at ? 'operational' : statusTone(incident.status)" :label="incident.resolved_at ? 'Resolved' : incident.status" />
                            </td>
                            <td class="pw-td">
                                <span class="rounded-full px-2 py-0.5 text-[11px] font-medium capitalize" :class="severityTone[incident.severity]">{{ incident.severity }}</span>
                            </td>
                            <td class="pw-td text-[12.5px] text-slate-600">{{ formatDateTime(incident.started_at) }}</td>
                            <td class="pw-td">{{ incident.duration }}</td>
                            <td class="pw-td">{{ incident.failure_count }}</td>
                            <td class="pw-td text-right">
                                <Link :href="`/workspaces/${slug}/incidents/${incident.id}`" class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100 hover:text-slate-700" title="View timeline">
                                    <AppIcon name="chevron-right" class="h-4 w-4" />
                                </Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <EmptyState
                v-else
                title="No incidents here"
                :description="filters.status === 'active' ? 'No unresolved incidents. Every monitor is within its thresholds.' : 'Incidents appear automatically when a monitor crosses its failure threshold.'"
                icon="alert"
            />

            <Pagination :paginator="incidents" />
        </section>
    </AppLayout>
</template>
