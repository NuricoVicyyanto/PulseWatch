<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import AppIcon from '@/Components/AppIcon.vue';
import EmptyState from '@/Components/EmptyState.vue';
import PageHeader from '@/Components/PageHeader.vue';
import Pagination from '@/Components/Pagination.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import type { Paginator, SharedData } from '@/types';
import { formatMs, formatPercent, relativeTime, statusTone } from '@/lib/format';

interface MonitorRow {
    id: string;
    name: string;
    type: string;
    url: string;
    method: string;
    status: string;
    is_enabled: boolean;
    interval_minutes: number;
    last_checked_at: string | null;
    response_time_ms: number | null;
    uptime: number | null;
    avg_response_ms: number | null;
    ssl_expires_at: string | null;
}

const props = defineProps<{
    monitors: Paginator<MonitorRow>;
    filters: { search: string; status: string };
    counts: { total: number; operational: number; down: number; paused: number };
    canManage: boolean;
}>();

const page = usePage<SharedData>();
const slug = computed(() => page.props.currentWorkspace?.slug ?? '');

const search = ref(props.filters.search);
let debounce: number | undefined;

function applyFilters(): void {
    router.get(
        `/workspaces/${slug.value}/monitors`,
        { search: search.value || undefined, status: props.filters.status },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

watch(search, () => {
    window.clearTimeout(debounce);
    debounce = window.setTimeout(applyFilters, 350);
});

function setStatus(status: string): void {
    router.get(
        `/workspaces/${slug.value}/monitors`,
        { search: search.value || undefined, status },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

const statusTabs = computed(() => [
    { key: 'all', label: 'All', count: props.counts.total },
    { key: 'operational', label: 'Operational', count: props.counts.operational },
    { key: 'down', label: 'Down', count: props.counts.down },
    { key: 'paused', label: 'Paused', count: props.counts.paused },
]);
</script>

<template>
    <Head title="Monitors" />

    <AppLayout>
        <PageHeader title="Monitors" description="HTTP and REST API checks running on your schedule.">
            <template #actions>
                <Link v-if="canManage" :href="`/workspaces/${slug}/monitors/create`" class="pw-btn-primary">
                    <AppIcon name="plus" class="h-4 w-4" />
                    New monitor
                </Link>
            </template>
        </PageHeader>

        <section class="mt-6 pw-card overflow-hidden">
            <div class="flex flex-col gap-3 border-b border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-wrap items-center gap-1">
                    <button
                        v-for="tab in statusTabs"
                        :key="tab.key"
                        type="button"
                        class="rounded-md px-2.5 py-1.5 text-[12px] font-medium transition-colors"
                        :class="filters.status === tab.key ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100'"
                        @click="setStatus(tab.key)"
                    >
                        {{ tab.label }}
                        <span class="ml-1 text-[11px]" :class="filters.status === tab.key ? 'text-slate-300' : 'text-slate-400'">{{ tab.count }}</span>
                    </button>
                </div>

                <div class="relative w-full sm:w-72">
                    <AppIcon name="search" class="pointer-events-none absolute left-2.5 top-2.5 h-4 w-4 text-slate-400" />
                    <input v-model="search" type="search" class="pw-input pl-8" placeholder="Search name or URL…" />
                </div>
            </div>

            <div v-if="monitors.data.length" class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-slate-50/70">
                        <tr>
                            <th class="pw-th">Monitor</th>
                            <th class="pw-th">Status</th>
                            <th class="pw-th">Uptime</th>
                            <th class="pw-th">Avg response</th>
                            <th class="pw-th">Interval</th>
                            <th class="pw-th">Last check</th>
                            <th class="pw-th text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="monitor in monitors.data" :key="monitor.id" class="hover:bg-slate-50/60">
                            <td class="pw-td">
                                <Link :href="`/workspaces/${slug}/monitors/${monitor.id}`" class="group flex items-start gap-3">
                                    <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-50 text-slate-500">
                                        <AppIcon :name="monitor.type === 'api' ? 'server' : 'monitor'" class="h-4 w-4" />
                                    </span>
                                    <span class="min-w-0">
                                        <span class="block truncate font-medium text-slate-900 group-hover:text-brand-700">{{ monitor.name }}</span>
                                        <span class="mt-0.5 block max-w-[22rem] truncate font-mono text-[11px] text-slate-500">
                                            {{ monitor.method }} {{ monitor.url }}
                                        </span>
                                    </span>
                                </Link>
                            </td>
                            <td class="pw-td">
                                <StatusBadge :status="monitor.status === 'paused' ? 'paused' : statusTone(monitor.status)" />
                            </td>
                            <td class="pw-td">
                                <span class="font-medium text-slate-900">{{ formatPercent(monitor.uptime) }}</span>
                                <span class="ml-1 text-[11px] text-slate-400">30d</span>
                            </td>
                            <td class="pw-td">{{ formatMs(monitor.response_time_ms) }}</td>
                            <td class="pw-td">{{ monitor.interval_minutes }}m</td>
                            <td class="pw-td text-[12px] text-slate-500">{{ relativeTime(monitor.last_checked_at) }}</td>
                            <td class="pw-td text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <Link :href="`/workspaces/${slug}/monitors/${monitor.id}`" class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100 hover:text-slate-700" title="View">
                                        <AppIcon name="external-link" class="h-4 w-4" />
                                    </Link>
                                    <Link v-if="canManage" :href="`/workspaces/${slug}/monitors/${monitor.id}/edit`" class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100 hover:text-slate-700" title="Edit">
                                        <AppIcon name="edit" class="h-4 w-4" />
                                    </Link>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <EmptyState
                v-else
                title="No monitors found"
                :description="filters.search || filters.status !== 'all' ? 'Try a different search or status filter.' : 'Create your first monitor to start measuring uptime and response time.'"
                icon="monitor"
            >
                <Link v-if="canManage && !filters.search && filters.status === 'all'" :href="`/workspaces/${slug}/monitors/create`" class="pw-btn-primary">
                    <AppIcon name="plus" class="h-4 w-4" />
                    Create monitor
                </Link>
            </EmptyState>

            <Pagination :paginator="monitors" />
        </section>
    </AppLayout>
</template>
