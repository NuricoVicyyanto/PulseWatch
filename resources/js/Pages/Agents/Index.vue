<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import AppIcon from '@/Components/AppIcon.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import EmptyState from '@/Components/EmptyState.vue';
import PageHeader from '@/Components/PageHeader.vue';
import type { SharedData } from '@/types';
import { formatDateTime, relativeTime } from '@/lib/format';

interface AgentRow {
    id: string;
    name: string;
    is_online: boolean;
    last_seen_at: string | null;
    last_ip: string | null;
    monitors_count: number;
    created_at: string | null;
}

const props = defineProps<{
    agents: AgentRow[];
    canManage: boolean;
    serverUrl: string;
}>();

const page = usePage<SharedData>();
const slug = computed(() => page.props.currentWorkspace?.slug ?? '');
const token = computed(() => page.props.flash.agent_token ?? null);
const form = useForm({ name: '' });
const removeTarget = ref<AgentRow | null>(null);
const removing = ref(false);
const rotating = ref<string | null>(null);
const copied = ref(false);

function createAgent(): void {
    form.post(`/workspaces/${slug.value}/agents`, {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}

function rotate(agent: AgentRow): void {
    rotating.value = agent.id;
    router.post(`/workspaces/${slug.value}/agents/${agent.id}/rotate`, {}, {
        preserveScroll: true,
        onFinish: () => (rotating.value = null),
    });
}

function remove(): void {
    if (!removeTarget.value) {
        return;
    }

    removing.value = true;
    router.delete(`/workspaces/${slug.value}/agents/${removeTarget.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            removing.value = false;
            removeTarget.value = null;
        },
    });
}

async function copyCommand(): Promise<void> {
    if (!token.value) {
        return;
    }

    await navigator.clipboard.writeText(`php artisan agent:run --server=${props.serverUrl} --token=${token.value}`);
    copied.value = true;
    window.setTimeout(() => (copied.value = false), 2000);
}
</script>

<template>
    <Head title="Agents" />

    <AppLayout>
        <PageHeader title="Agents" description="Check private endpoints from inside your network." />

        <section v-if="token" class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-5">
            <h2 class="text-[13.5px] font-semibold text-slate-900">Agent token</h2>
            <p class="mt-1 text-[12px] text-slate-600">Copy this now. It is shown once.</p>
            <div class="mt-3 flex items-center gap-2 rounded-lg border border-amber-200 bg-white px-3 py-2">
                <code class="min-w-0 flex-1 truncate font-mono text-[11.5px] text-slate-700">{{ token }}</code>
                <button type="button" class="text-slate-500 hover:text-slate-800" aria-label="Copy token" @click="copyCommand">
                    <AppIcon :name="copied ? 'check' : 'copy'" class="h-4 w-4" />
                </button>
            </div>
            <p class="mt-3 text-[11.5px] text-slate-600">Run inside the private network:</p>
            <pre class="mt-1.5 overflow-x-auto rounded-lg bg-slate-900 p-3 font-mono text-[11px] text-slate-200">php artisan agent:run --server={{ serverUrl }} --token={{ token }}</pre>
        </section>

        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            <section v-if="canManage" class="pw-card p-5">
                <h2 class="text-[14px] font-semibold text-slate-900">Add agent</h2>
                <p class="mt-1 text-[12px] text-slate-500">Tokens are hashed and shown once.</p>
                <form class="mt-4 space-y-3" @submit.prevent="createAgent">
                    <div>
                        <label class="pw-label" for="agent-name">Agent name</label>
                        <input id="agent-name" v-model="form.name" type="text" required class="pw-input" placeholder="Office network" />
                        <p v-if="form.errors.name" class="pw-error">{{ form.errors.name }}</p>
                    </div>
                    <button type="submit" class="pw-btn-primary w-full" :disabled="form.processing">
                        {{ form.processing ? 'Creating…' : 'Create agent' }}
                    </button>
                </form>
            </section>

            <section class="pw-card overflow-hidden lg:col-span-2">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-[14px] font-semibold text-slate-900">Agents</h2>
                    <p class="mt-0.5 text-[12px] text-slate-500">{{ agents.length }} configured.</p>
                </div>

                <ul v-if="agents.length" class="divide-y divide-slate-100">
                    <li v-for="agent in agents" :key="agent.id" class="px-5 py-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="h-2 w-2 rounded-full" :class="agent.is_online ? 'bg-emerald-500' : 'bg-slate-300'" />
                                    <p class="truncate text-[13px] font-medium text-slate-900">{{ agent.name }}</p>
                                    <span class="text-[11px]" :class="agent.is_online ? 'text-emerald-700' : 'text-slate-400'">{{ agent.is_online ? 'Online' : 'Offline' }}</span>
                                </div>
                                <p class="mt-1 text-[11.5px] text-slate-500">
                                    {{ agent.monitors_count }} monitor(s) · last seen {{ relativeTime(agent.last_seen_at) }}
                                    <template v-if="agent.last_ip"> · {{ agent.last_ip }}</template>
                                </p>
                            </div>

                            <div v-if="canManage" class="flex shrink-0 items-center gap-1">
                                <button type="button" class="pw-btn-ghost !px-2 !py-1 text-[11.5px]" :disabled="rotating === agent.id" @click="rotate(agent)">
                                    {{ rotating === agent.id ? 'Rotating…' : 'Rotate token' }}
                                </button>
                                <button type="button" class="rounded p-1.5 text-slate-400 hover:bg-red-50 hover:text-red-600" aria-label="Delete agent" @click="removeTarget = agent">
                                    <AppIcon name="trash" class="h-3.5 w-3.5" />
                                </button>
                            </div>
                        </div>
                    </li>
                </ul>

                <EmptyState v-else title="No agents yet" description="Add an agent to check internal URLs." icon="server" />
            </section>
        </div>

        <section class="mt-6 rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-[13.5px] font-semibold text-slate-900">How it works</h2>
            <ol class="mt-3 space-y-2 text-[12.5px] leading-relaxed text-slate-600">
                <li>1. Create an agent and copy its token.</li>
                <li>2. Run the command on a machine inside the private network.</li>
                <li>3. Assign monitors to the agent in the monitor form.</li>
            </ol>
            <p class="mt-3 text-[11.5px] text-slate-500">Agent checks allow private addresses but still block cloud metadata endpoints.</p>
        </section>

        <ConfirmDialog
            :open="removeTarget !== null"
            title="Remove agent"
            :message="`Remove ${removeTarget?.name}? Its monitors will run from the cloud again.`"
            confirm-label="Remove agent"
            :processing="removing"
            @update:open="removeTarget = null"
            @confirm="remove"
        />
    </AppLayout>
</template>
