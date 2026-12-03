<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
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
        agent: string | null;
        uptime: { day: number | null; week: number | null; month: number | null };
    };
    results: Paginator<ResultRow>;
    incidents: Array<{ id: string; status: string; started_at: string; resolved_at: string | null; duration: string }>;
    maintenanceWindows: Array<{ id: string; title: string; starts_at: string; ends_at: string; is_active: boolean }>;
    canManage: boolean;
}>();

const page = usePage<SharedData>();
const slug = computed(() => page.props.currentWorkspace?.slug ?? '');
const confirmDelete = ref(false);
const deleting = ref(false);
const maintenanceOpen = ref(false);
const maintenanceForm = useForm({ title: '', starts_at: '', ends_at: '' });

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

function scheduleMaintenance(): void {
    maintenanceForm.post(`/workspaces/${slug.value}/monitors/${props.monitor.id}/maintenance`, {
        preserveScroll: true,
        onSuccess: () => {
            maintenanceForm.reset();
            maintenanceOpen.value = false;
        },
    });
}

function removeMaintenance(id: string): void {
    router.delete(`/workspaces/${slug.value}/monitors/${props.monitor.id}/maintenance/${id}`, {
        preserveScroll: true,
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
                <p class="text-[12px] font-medium text-slate-400">Last 24 hours</p>
                <p class="mt-2 text-[26px] font-semibold leading-none text-slate-900">{{ formatPercent(monitor.uptime.day) }}</p>
                <p class="mt-2 text-[12px] text-slate-500">Uptime</p>
            </div>
            <div class="pw-card p-5">
                <p class="text-[12px] font-medium text-slate-400">Last 7 days</p>
                <p class="mt-2 text-[26px] font-semibold leading-none text-slate-900">{{ formatPercent(monitor.uptime.week) }}</p>
                <p class="mt-2 text-[12px] text-slate-500">Uptime</p>
            </div>
            <div class="pw-card p-5">
                <p class="text-[12px] font-medium text-slate-400">Last 30 days</p>
                <p class="mt-2 text-[26px] font-semibold leading-none text-slate-900">{{ formatPercent(monitor.uptime.month) }}</p>
                <p class="mt-2 text-[12px] text-slate-500">Uptime</p>
            </div>
            <div class="pw-card p-5">
                <p class="text-[12px] font-medium text-slate-400">Latest response</p>
                <p class="mt-2 text-[26px] font-semibold leading-none text-slate-900">{{ formatMs(results.data[0]?.response_time_ms) }}</p>
                <p class="mt-2 text-[12px] text-slate-500">HTTP {{ results.data[0]?.status_code ?? '-' }}</p>
            </div>
        </section>

        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            <section class="pw-card lg:col-span-2">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-[14px] font-semibold text-slate-900">Check history</h2>
                    <p class="mt-0.5 text-[12px] text-slate-500">Latest first.</p>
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
                                <td class="pw-td font-mono text-[12px]">{{ result.status_code ?? '-' }}</td>
                                <td class="pw-td">{{ formatMs(result.response_time_ms) }}</td>
                                <td class="pw-td max-w-[18rem] truncate text-[12px] text-slate-500" :title="result.error_message ?? ''">
                                    {{ result.error_message ?? 'Response matched expectations' }}
                                </td>
                                <td class="pw-td text-right text-[12px] text-slate-500">{{ formatDateTime(result.checked_at) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-else class="px-5 py-10 text-center text-[13px] text-slate-500">No checks yet.</div>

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
                            <dt class="text-slate-500">Checker</dt>
                            <dd class="font-medium text-slate-900">{{ monitor.agent ?? 'PulseWatch cloud' }}</dd>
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

                    <p v-else class="mt-3 text-[12.5px] text-slate-500">Recorded on the next HTTPS check.</p>
                </section>

                <section v-if="canManage" class="pw-card">
                    <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                        <div>
                            <h2 class="text-[14px] font-semibold text-slate-900">Maintenance</h2>
                            <p class="mt-0.5 text-[12px] text-slate-500">Alerts paused during the window.</p>
                        </div>
                        <button type="button" class="pw-btn-ghost !px-2 !py-1 text-[12px]" @click="maintenanceOpen = !maintenanceOpen">
                            {{ maintenanceOpen ? 'Close' : 'Schedule' }}
                        </button>
                    </div>

                    <div v-if="maintenanceOpen" class="border-b border-slate-100 p-4">
                        <form class="space-y-3" @submit.prevent="scheduleMaintenance">
                            <div>
                                <label class="pw-label" for="maintenance-title">Title</label>
                                <input id="maintenance-title" v-model="maintenanceForm.title" type="text" required class="pw-input" placeholder="Database upgrade" />
                                <p v-if="maintenanceForm.errors.title" class="pw-error">{{ maintenanceForm.errors.title }}</p>
                            </div>
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="pw-label" for="maintenance-start">Starts</label>
                                    <input id="maintenance-start" v-model="maintenanceForm.starts_at" type="datetime-local" required class="pw-input" />
                                    <p v-if="maintenanceForm.errors.starts_at" class="pw-error">{{ maintenanceForm.errors.starts_at }}</p>
                                </div>
                                <div>
                                    <label class="pw-label" for="maintenance-end">Ends</label>
                                    <input id="maintenance-end" v-model="maintenanceForm.ends_at" type="datetime-local" required class="pw-input" />
                                    <p v-if="maintenanceForm.errors.ends_at" class="pw-error">{{ maintenanceForm.errors.ends_at }}</p>
                                </div>
                            </div>
                            <button type="submit" class="pw-btn-secondary w-full" :disabled="maintenanceForm.processing">
                                {{ maintenanceForm.processing ? 'Saving…' : 'Schedule window' }}
                            </button>
                        </form>
                    </div>

                    <ul v-if="maintenanceWindows.length" class="divide-y divide-slate-100">
                        <li v-for="window in maintenanceWindows" :key="window.id" class="px-5 py-3">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="truncate text-[12.5px] font-medium text-slate-900">{{ window.title }}</p>
                                    <p class="mt-0.5 text-[11.5px] text-slate-500">
                                        {{ formatDateTime(window.starts_at) }} to {{ formatDateTime(window.ends_at) }}
                                    </p>
                                </div>
                                <div class="flex shrink-0 items-center gap-2">
                                    <span v-if="window.is_active" class="text-[10.5px] font-medium text-sky-700">Active</span>
                                    <button type="button" class="rounded p-1 text-slate-400 hover:bg-red-50 hover:text-red-600" aria-label="Remove maintenance window" @click="removeMaintenance(window.id)">
                                        <AppIcon name="x" class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </div>
                        </li>
                    </ul>
                    <p v-else-if="!maintenanceOpen" class="px-5 py-5 text-center text-[12px] text-slate-500">No maintenance scheduled.</p>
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
            :message="`Delete “${monitor.name}”? History will be removed.`"
            confirm-label="Delete monitor"
            :processing="deleting"
            @update:open="confirmDelete = $event"
            @confirm="destroy"
        />
    </AppLayout>
</template>
