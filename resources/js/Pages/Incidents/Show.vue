<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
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
    canComment: boolean;
}>();

const page = usePage<SharedData>();
const slug = computed(() => page.props.currentWorkspace?.slug ?? '');
const noteForm = useForm({ message: '' });

function acknowledge(): void {
    router.post(`/workspaces/${slug.value}/incidents/${props.incident.id}/acknowledge`, {}, { preserveScroll: true });
}

function addNote(): void {
    noteForm.post(`/workspaces/${slug.value}/incidents/${props.incident.id}/notes`, {
        preserveScroll: true,
        onSuccess: () => noteForm.reset(),
    });
}

const eventTone: Record<string, string> = {
    created: 'bg-red-500',
    recovering: 'bg-sky-500',
    resolved: 'bg-emerald-500',
    note: 'bg-slate-400',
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
            <span class="text-[11px] font-medium capitalize text-slate-500">{{ incident.severity }}</span>
            <span class="text-[12px] text-slate-500">Duration {{ incident.duration }}</span>
            <span class="text-slate-300">·</span>
            <span class="text-[12px] text-slate-500">{{ incident.failure_count }} failed checks</span>
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            <section class="pw-card lg:col-span-2">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-[14px] font-semibold text-slate-900">Timeline</h2>
                    <p class="mt-0.5 text-[12px] text-slate-500">Detection and recovery.</p>
                </div>

                <ol class="relative space-y-5 px-5 py-5">
                    <li v-for="event in incident.events" :key="event.id" class="relative flex gap-3.5">
                        <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full" :class="eventTone[event.type] ?? 'bg-slate-400'" />
                        <div class="min-w-0 pb-1">
                            <div class="flex flex-wrap items-baseline gap-2">
                                <p class="text-[13px] font-medium capitalize text-slate-900">{{ event.type }}</p>
                                <span class="text-[11px] text-slate-400">{{ formatDateTime(event.occurred_at) }}</span>
                            </div>
                            <p class="mt-1 text-[12.5px] leading-relaxed text-slate-600">{{ event.message }}</p>
                        </div>
                    </li>
                </ol>

                <form v-if="canComment" class="border-t border-slate-200 px-5 py-4" @submit.prevent="addNote">
                    <label class="pw-label" for="incident-note">Add note</label>
                    <textarea id="incident-note" v-model="noteForm.message" rows="2" required maxlength="2000" class="pw-input" placeholder="Update for the team or customers." />
                    <p v-if="noteForm.errors.message" class="pw-error">{{ noteForm.errors.message }}</p>
                    <button type="submit" class="pw-btn-secondary mt-3" :disabled="noteForm.processing">
                        {{ noteForm.processing ? 'Saving…' : 'Add note' }}
                    </button>
                </form>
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
