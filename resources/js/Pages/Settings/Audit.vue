<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import AppIcon from '@/Components/AppIcon.vue';
import PageHeader from '@/Components/PageHeader.vue';
import Pagination from '@/Components/Pagination.vue';
import type { Paginator, SharedData } from '@/types';
import { formatDateTime } from '@/lib/format';

interface LogRow {
    id: string;
    action: string;
    actor: string;
    metadata: Record<string, unknown> | null;
    ip_address: string | null;
    created_at: string | null;
}

const props = defineProps<{
    logs: Paginator<LogRow>;
    actions: string[];
    filters: { action: string };
}>();

const page = usePage<SharedData>();
const slug = computed(() => page.props.currentWorkspace?.slug ?? '');

function filter(action: string): void {
    router.get(`/workspaces/${slug.value}/audit-logs`, { action: action || undefined }, { preserveState: true, preserveScroll: true, replace: true });
}

function metadataLabel(metadata: Record<string, unknown> | null): string {
    if (!metadata || Object.keys(metadata).length === 0) {
        return '—';
    }

    return Object.entries(metadata)
        .map(([key, value]) => `${key}: ${typeof value === 'object' ? JSON.stringify(value) : value}`)
        .join(' · ');
}
</script>

<template>
    <Head title="Audit logs" />

    <AppLayout>
        <PageHeader title="Audit logs" description="Sensitive workspace actions, actors and request context.">
            <template #actions>
                <Link :href="`/workspaces/${slug}/settings`" class="pw-btn-secondary">
                    <AppIcon name="arrow-left" class="h-4 w-4" />
                    Settings
                </Link>
            </template>
        </PageHeader>

        <section class="mt-6 pw-card overflow-hidden">
            <div class="flex flex-col gap-3 border-b border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-[12px] text-slate-500">{{ logs.total }} recorded actions</p>
                <select :value="filters.action" class="pw-select w-full sm:w-64" @change="filter(($event.target as HTMLSelectElement).value)">
                    <option value="">All actions</option>
                    <option v-for="action in actions" :key="action" :value="action">{{ action }}</option>
                </select>
            </div>

            <div v-if="logs.data.length" class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-slate-50/70">
                        <tr>
                            <th class="pw-th">Action</th>
                            <th class="pw-th">Actor</th>
                            <th class="pw-th">Details</th>
                            <th class="pw-th">IP</th>
                            <th class="pw-th text-right">When</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="log in logs.data" :key="log.id" class="hover:bg-slate-50/60">
                            <td class="pw-td font-mono text-[11.5px] text-slate-800">{{ log.action }}</td>
                            <td class="pw-td">{{ log.actor }}</td>
                            <td class="pw-td max-w-[26rem] truncate text-[11.5px] text-slate-500" :title="metadataLabel(log.metadata)">{{ metadataLabel(log.metadata) }}</td>
                            <td class="pw-td font-mono text-[11px] text-slate-500">{{ log.ip_address ?? '—' }}</td>
                            <td class="pw-td text-right text-[12px] text-slate-500">{{ formatDateTime(log.created_at) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <p v-else class="px-5 py-10 text-center text-[13px] text-slate-500">No audit entries match this filter.</p>

            <Pagination :paginator="logs" />
        </section>
    </AppLayout>
</template>
