<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import AppIcon from '@/Components/AppIcon.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import type { SharedData } from '@/types';
import { formatDateTime, statusTone } from '@/lib/format';

const props = defineProps<{
    incident: {
        id: string;
        status: string;
        severity: string;
        started_at: string;
        resolved_at: string | null;
        acknowledged_at: string | null;
        duration: string;
        failure_count: number;
        last_error: string | null;
        monitor: { id: string; name: string; url: string; status: string };
        events: Array<{ id: string; type: string; message: string; occurred_at: string }>;
    };
    canAcknowledge: boolean;
}>();

const page = usePage<SharedData>();
const slug = computed(() => page.props.currentWorkspace?.slug ?? '');

function acknowledge(): void {
    router.post(`/workspaces/${slug.value}/incidents/${props.incident.id}/acknowledge`, {}, { preserveScroll: true });
}

const eventTone: Record<string, string> = {
    created: 'bg-red-50 text-red-600',
    recovering: 'bg-sky-50 text-sky-600',
    resolved: 'bg-emerald-50 text-emerald-600',
};
</script>

<template>
    <Head :title="`Incident · ${incident.monitor.name}`" />

    <AppLayout>
        <div class="mb-5">
            <Link :href="`/workspaces/${slug}/incidents`" class="inline-flex items-center gap-1.5 text-[12.5px] font-medium text-slate-500 hover:text-slate-800">
                <AppIcon name="arrow-left" class="h-3.5 w-3.5" />
                Back to incidents
            </Link>
        </div>

        <PageHeader :title="`Incident · ${incident.monitor.name}`" :description="`Detected ${formatDateTime(incident.started_at)}`">
            <template #actions>
                <button v-if="canAcknowledge" type="button" class="pw-btn-secondary" :disabled="Boolean(incident.acknowledged_at)" @click="acknowledge">
                    <AppIcon name="check" class="h-4 w-4" />
                    {{ incident.acknowledged_at ? 'Acknowledged' : 'Acknowledge' }}
                </button>
                <Link :href="`/workspaces/${slug}/monitors/${incident.monitor.id}`" class="pw-btn-secondary">
                    <AppIcon name="monitor" class="h-4 w-4" />
                    View monitor
                </Link>
            </template>
        </PageHeader>

        <div class="mt-5 flex flex-wrap items-center gap-3">
            <StatusBadge :status="incident.resolved_at ? 'operational' : statusTone(incident.status)" :label="incident.resolved_at ? 'Resolved' : incident.status" />
            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium capitalize text-slate-600">{{ incident.severity }}</span>
            <span class="text-[12px] text-slate-500">Duration {{ incident.duration }}</span>
            <span class="text-slate-300">·</span>
            <span class="text-[12px] text-slate-500">{{ incident.failure_count }} failed checks</span>
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            <section class="pw-card lg:col-span-2">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-[14px] font-semibold text-slate-900">Timeline</h2>
                    <p class="mt-0.5 text-[12px] text-slate-500">Detection, recovery progress and resolution.</p>
                </div>

                <ol class="relative space-y-5 px-5 py-5">
                    <li v-for="event in incident.events" :key="event.id" class="relative flex gap-3.5">
                        <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full" :class="eventTone[event.type] ?? 'bg-slate-100 text-slate-500'">
                            <AppIcon :name="event.type === 'resolved' ? 'check' : event.type === 'recovering' ? 'refresh' : 'alert'" class="h-4 w-4" />
                        </span>
                        <div class="min-w-0 pb-1">
                            <div class="flex flex-wrap items-baseline gap-2">
                                <p class="text-[13px] font-medium capitalize text-slate-900">{{ event.type }}</p>
                                <span class="text-[11px] text-slate-400">{{ formatDateTime(event.occurred_at) }}</span>
                            </div>
                            <p class="mt-1 text-[12.5px] leading-relaxed text-slate-600">{{ event.message }}</p>
                        </div>
                    </li>
                </ol>
            </section>

            <div class="space-y-6">
                <section class="pw-card p-5">
                    <h2 class="text-[14px] font-semibold text-slate-900">Details</h2>
                    <dl class="mt-4 space-y-3 text-[12.5px]">
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-slate-500">Monitor</dt>
                            <dd class="font-medium text-slate-900">{{ incident.monitor.name }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-slate-500">Started</dt>
                            <dd class="font-medium text-slate-900">{{ formatDateTime(incident.started_at) }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-slate-500">Resolved</dt>
                            <dd class="font-medium text-slate-900">{{ incident.resolved_at ? formatDateTime(incident.resolved_at) : 'Ongoing' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-slate-500">Acknowledged</dt>
                            <dd class="font-medium text-slate-900">{{ incident.acknowledged_at ? formatDateTime(incident.acknowledged_at) : 'No' }}</dd>
                        </div>
                    </dl>
                </section>

                <section v-if="incident.last_error" class="pw-card p-5">
                    <h2 class="text-[14px] font-semibold text-slate-900">Last error</h2>
                    <pre class="mt-3 whitespace-pre-wrap rounded-lg bg-slate-950 p-3.5 font-mono text-[11.5px] leading-relaxed text-slate-200">{{ incident.last_error }}</pre>
                    <p class="mt-2 text-[11px] text-slate-500">Request headers, bodies and credentials are never stored in incident errors.</p>
                </section>
            </div>
        </div>
    </AppLayout>
</template>
