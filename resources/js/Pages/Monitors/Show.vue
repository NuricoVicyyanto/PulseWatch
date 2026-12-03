<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import AppIcon from '@/Components/AppIcon.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import PageHeader from '@/Components/PageHeader.vue';
import Pagination from '@/Components/Pagination.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import type { Paginator, SharedData } from '@/types';
import { daysUntil, formatDateTime, formatMs, formatPercent, relativeTime, statusTone } from '@/lib/format';

interface ResultRow {
    id: string;
    status: string;
    status_code: number | null;
    response_time_ms: number | null;
    error_type: string | null;
    error_message: string | null;
    checked_at: string;
}

const props = defineProps<{
    monitor: {
        id: string;
        name: string;
        type: string;
        url: string;
        method: string;
        status: string;
        is_enabled: boolean;
        expected_status: number;
        expected_content: string | null;
        interval_minutes: number;
        timeout_seconds: number;
        failure_threshold: number;
        recovery_threshold: number;
        last_checked_at: string | null;
        next_check_at: string | null;
        ssl_expires_at: string | null;
        ssl_issuer: string | null;
        created_at: string | null;
        uptime: { day: number | null; week: number | null; month: number | null };
    };
    results: Paginator<ResultRow>;
    incidents: Array<{ id: string; status: string; started_at: string; resolved_at: string | null; duration: string }>;
    canManage: boolean;
}>();

const page = usePage<SharedData>();
const slug = computed(() => page.props.currentWorkspace?.slug ?? '');
const confirmDelete = ref(false);
const deleting = ref(false);

const sslDays = computed(() => daysUntil(props.monitor.ssl_expires_at));

function runCheck(): void {
    router.post(`/workspaces/${slug.value}/monitors/${props.monitor.id}/run`, {}, { preserveScroll: true });
}

function toggle(): void {
    const action = props.monitor.is_enabled ? 'pause' : 'resume';
    router.patch(`/workspaces/${slug.value}/monitors/${props.monitor.id}/${action}`, {}, { preserveScroll: true });
}

function destroy(): void {
    deleting.value = true;
    router.delete(`/workspaces/${slug.value}/monitors/${props.monitor.id}`, {
        onFinish: () => {
            deleting.value = false;
            confirmDelete.value = false;
        },
    });
}
</script>

<template>
    <Head :title="monitor.name" />

    <AppLayout>
        <div class="mb-5">
            <Link :href="`/workspaces/${slug}/monitors`" class="inline-flex items-center gap-1.5 text-[12.5px] font-medium text-slate-500 hover:text-slate-800">
                <AppIcon name="arrow-left" class="h-3.5 w-3.5" />
                Back to monitors
            </Link>
        </div>

        <PageHeader :title="monitor.name" :description="`${monitor.method} ${monitor.url}`">
            <template #actions>
                <button type="button" class="pw-btn-secondary" :disabled="!monitor.is_enabled" @click="runCheck">
                    <AppIcon name="refresh" class="h-4 w-4" />
                    Run now
                </button>
                <button type="button" class="pw-btn-secondary" @click="toggle">
                    <AppIcon :name="monitor.is_enabled ? 'pause' : 'play'" class="h-4 w-4" />
                    {{ monitor.is_enabled ? 'Pause' : 'Resume' }}
                </button>
                <Link v-if="canManage" :href="`/workspaces/${slug}/monitors/${monitor.id}/edit`" class="pw-btn-secondary">
                    <AppIcon name="edit" class="h-4 w-4" />
                    Edit
                </Link>
                <button v-if="canManage" type="button" class="pw-btn-ghost text-red-600 hover:bg-red-50" @click="confirmDelete = true" aria-label="Delete monitor">
                    <AppIcon name="trash" class="h-4 w-4" />
                </button>
            </template>
        </PageHeader>

        <div class="mt-5 flex flex-wrap items-center gap-2">
            <StatusBadge :status="monitor.status === 'paused' ? 'paused' : statusTone(monitor.status)" />
            <span class="text-[12px] text-slate-500">Last checked {{ relativeTime(monitor.last_checked_at) }}</span>
            <span class="text-slate-300">·</span>
            <span class="text-[12px] text-slate-500">Next check {{ relativeTime(monitor.next_check_at) }}</span>
        </div>

        <section class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="pw-card p-5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Last 24 hours</p>
                <p class="mt-2 text-[26px] font-semibold leading-none text-slate-900">{{ formatPercent(monitor.uptime.day) }}</p>
                <p class="mt-2 text-[12px] text-slate-500">Uptime</p>
            </div>
            <div class="pw-card p-5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Last 7 days</p>
                <p class="mt-2 text-[26px] font-semibold leading-none text-slate-900">{{ formatPercent(monitor.uptime.week) }}</p>
                <p class="mt-2 text-[12px] text-slate-500">Uptime</p>
            </div>
            <div class="pw-card p-5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Last 30 days</p>
                <p class="mt-2 text-[26px] font-semibold leading-none text-slate-900">{{ formatPercent(monitor.uptime.month) }}</p>
                <p class="mt-2 text-[12px] text-slate-500">Uptime</p>
            </div>
            <div class="pw-card p-5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Latest response</p>
                <p class="mt-2 text-[26px] font-semibold leading-none text-slate-900">{{ formatMs(results.data[0]?.response_time_ms) }}</p>
                <p class="mt-2 text-[12px] text-slate-500">HTTP {{ results.data[0]?.status_code ?? '—' }}</p>
            </div>
        </section>

        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            <section class="pw-card lg:col-span-2">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-[14px] font-semibold text-slate-900">Check history</h2>
                    <p class="mt-0.5 text-[12px] text-slate-500">Most recent checks first.</p>
                </div>

                <div v-if="results.data.length" class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-slate-50/70">
                            <tr>
                                <th class="pw-th">Result</th>
                                <th class="pw-th">Code</th>
                                <th class="pw-th">Response</th>
                                <th class="pw-th">Detail</th>
                                <th class="pw-th text-right">Checked</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="result in results.data" :key="result.id" class="hover:bg-slate-50/60">
                                <td class="pw-td"><StatusBadge :status="statusTone(result.status)" /></td>
                                <td class="pw-td font-mono text-[12px]">{{ result.status_code ?? '—' }}</td>
                                <td class="pw-td">{{ formatMs(result.response_time_ms) }}</td>
                                <td class="pw-td max-w-[18rem] truncate text-[12px] text-slate-500" :title="result.error_message ?? ''">
                                    {{ result.error_message ?? 'Response matched expectations' }}
                                </td>
                                <td class="pw-td text-right text-[12px] text-slate-500">{{ formatDateTime(result.checked_at) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-else class="px-5 py-10 text-center text-[13px] text-slate-500">No checks recorded yet. Run a check or wait for the scheduler.</div>

                <Pagination :paginator="results" />
            </section>

            <div class="space-y-6">
                <section class="pw-card p-5">
                    <h2 class="text-[14px] font-semibold text-slate-900">Configuration</h2>
                    <dl class="mt-4 space-y-3 text-[12.5px]">
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-slate-500">Type</dt>
                            <dd class="font-medium capitalize text-slate-900">{{ monitor.type === 'api' ? 'REST API' : 'Website' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-slate-500">Interval</dt>
                            <dd class="font-medium text-slate-900">{{ monitor.interval_minutes }} minutes</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-slate-500">Timeout</dt>
                            <dd class="font-medium text-slate-900">{{ monitor.timeout_seconds }}s</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-slate-500">Expected status</dt>
                            <dd class="font-medium text-slate-900">{{ monitor.expected_status }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-slate-500">Thresholds</dt>
                            <dd class="font-medium text-slate-900">{{ monitor.failure_threshold }} fail / {{ monitor.recovery_threshold }} recover</dd>
                        </div>
                        <div v-if="monitor.expected_content" class="flex items-start justify-between gap-3">
                            <dt class="shrink-0 text-slate-500">Expected content</dt>
                            <dd class="truncate font-mono text-[11px] text-slate-700">{{ monitor.expected_content }}</dd>
                        </div>
                    </dl>
                </section>

                <section v-if="monitor.url.startsWith('https://')" class="pw-card p-5">
                    <div class="flex items-center gap-2">
                        <span class="flex h-7 w-7 items-center justify-center rounded-md bg-slate-50 text-slate-500">
                            <AppIcon name="lock" class="h-4 w-4" />
                        </span>
                        <h2 class="text-[14px] font-semibold text-slate-900">TLS certificate</h2>
                    </div>

                    <div v-if="monitor.ssl_expires_at" class="mt-4">
                        <div class="flex items-baseline justify-between">
                            <p class="text-[24px] font-semibold leading-none" :class="sslDays !== null && sslDays <= 14 ? 'text-amber-600' : 'text-slate-900'">
                                {{ sslDays !== null && sslDays >= 0 ? `${sslDays} days` : 'Expired' }}
                            </p>
                            <span class="text-[11px] text-slate-500">remaining</span>
                        </div>
                        <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-slate-100">
                            <div
                                class="h-full rounded-full"
                                :class="sslDays !== null && sslDays <= 14 ? 'bg-amber-500' : 'bg-emerald-500'"
                                :style="{ width: `${Math.max(2, Math.min(100, ((sslDays ?? 0) / 90) * 100))}%` }"
                            />
                        </div>
                        <p class="mt-3 text-[12px] text-slate-500">Expires {{ formatDateTime(monitor.ssl_expires_at) }}</p>
                        <p class="mt-1 truncate text-[12px] text-slate-500">Issuer: {{ monitor.ssl_issuer ?? 'Unknown' }}</p>
                    </div>

                    <p v-else class="mt-3 text-[12.5px] text-slate-500">The certificate will be recorded on the next successful HTTPS check.</p>
                </section>

                <section class="pw-card">
                    <div class="border-b border-slate-200 px-5 py-4">
                        <h2 class="text-[14px] font-semibold text-slate-900">Incidents</h2>
                    </div>
                    <ul v-if="incidents.length" class="divide-y divide-slate-100">
                        <li v-for="incident in incidents" :key="incident.id" class="px-5 py-3">
                            <Link :href="`/workspaces/${slug}/incidents/${incident.id}`" class="flex items-center justify-between gap-3 group">
                                <div>
                                    <p class="text-[12.5px] font-medium text-slate-900 group-hover:text-brand-700">{{ formatDateTime(incident.started_at) }}</p>
                                    <p class="text-[11.5px] text-slate-500">{{ incident.duration }}</p>
                                </div>
                                <StatusBadge :status="incident.resolved_at ? 'operational' : statusTone(incident.status)" :label="incident.resolved_at ? 'Resolved' : incident.status" />
                            </Link>
                        </li>
                    </ul>
                    <p v-else class="px-5 py-6 text-center text-[12.5px] text-slate-500">No incidents recorded.</p>
                </section>
            </div>
        </div>

        <ConfirmDialog
            :open="confirmDelete"
            title="Delete monitor"
            :message="`Delete “${monitor.name}”? All check history and incidents for this monitor will be removed.`"
            confirm-label="Delete monitor"
            :processing="deleting"
            @update:open="confirmDelete = $event"
            @confirm="destroy"
        />
    </AppLayout>
</template>
