<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import AppIcon from '@/Components/AppIcon.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import Modal from '@/Components/Modal.vue';
import PageHeader from '@/Components/PageHeader.vue';
import type { SharedData } from '@/types';
import { formatDateTime } from '@/lib/format';

interface EventRow {
    event: string;
    label: string;
    description: string;
    workspace_enabled: boolean;
    email_enabled: boolean;
    telegram_enabled: boolean;
}

interface ChannelRow {
    id: string;
    type: string;
    name: string;
    is_enabled: boolean;
    verified: boolean;
    created_at: string | null;
}

const props = defineProps<{
    channels: ChannelRow[];
    events: EventRow[];
    logs: Array<{ id: string; event: string; channel_type: string; recipient: string | null; status: string; sent_at: string | null; created_at: string | null }>;
    canManage: boolean;
    mailer: string;
}>();

const page = usePage<SharedData>();
const slug = computed(() => page.props.currentWorkspace?.slug ?? '');
const channelOpen = ref(false);
const removeTarget = ref<ChannelRow | null>(null);
const removing = ref(false);

const workspaceForm = useForm({
    events: Object.fromEntries(props.events.map((event) => [event.event, event.workspace_enabled])) as Record<string, boolean>,
});

const preferenceForm = useForm({
    preferences: props.events.map((event) => ({
        event: event.event,
        email_enabled: event.email_enabled,
        telegram_enabled: event.telegram_enabled,
    })),
});

const channelForm = useForm({
    name: 'Telegram alerts',
    type: 'telegram',
    bot_token: '',
    chat_id: '',
    webhook_url: '',
    webhook_secret: '',
});

function saveWorkspace(): void {
    workspaceForm.patch(`/workspaces/${slug.value}/notifications/settings`, { preserveScroll: true });
}

function savePreferences(): void {
    preferenceForm.put(`/workspaces/${slug.value}/notifications/preferences`, { preserveScroll: true });
}

function addChannel(): void {
    channelForm.post(`/workspaces/${slug.value}/notifications/channels`, {
        preserveScroll: true,
        onSuccess: () => {
            channelForm.reset('bot_token', 'chat_id', 'webhook_url', 'webhook_secret');
            channelOpen.value = false;
        },
    });
}

function toggle(channel: ChannelRow): void {
    router.patch(`/workspaces/${slug.value}/notifications/channels/${channel.id}/toggle`, {}, { preserveScroll: true });
}

function test(channel: ChannelRow): void {
    router.post(`/workspaces/${slug.value}/notifications/channels/${channel.id}/test`, {}, { preserveScroll: true });
}

function remove(): void {
    if (!removeTarget.value) {
        return;
    }

    removing.value = true;
    router.delete(`/workspaces/${slug.value}/notifications/channels/${removeTarget.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            removing.value = false;
            removeTarget.value = null;
        },
    });
}
</script>

<template>
    <Head title="Notifications" />

    <AppLayout>
        <PageHeader title="Notifications" description="Channels and alert preferences." />

        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            <section class="pw-card lg:col-span-2">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                    <div>
                        <h2 class="text-[14px] font-semibold text-slate-900">Workspace alert events</h2>
                        <p class="mt-0.5 text-[12px] text-slate-500">Applies to everyone.</p>
                    </div>
                    <button v-if="canManage" type="button" class="pw-btn-secondary !px-2.5 !py-1.5 text-[12px]" :disabled="workspaceForm.processing" @click="saveWorkspace">
                        Save
                    </button>
                </div>

                <ul class="divide-y divide-slate-100">
                    <li v-for="event in events" :key="event.event" class="flex items-start justify-between gap-4 px-5 py-3.5">
                        <div class="min-w-0">
                            <p class="text-[13px] font-medium text-slate-900">{{ event.label }}</p>
                            <p class="mt-0.5 text-[11.5px] leading-relaxed text-slate-500">{{ event.description }}</p>
                        </div>
                        <button
                            type="button"
                            role="switch"
                            :aria-checked="workspaceForm.events[event.event]"
                            class="relative mt-0.5 h-5 w-9 shrink-0 rounded-full transition-colors disabled:opacity-50"
                            :class="workspaceForm.events[event.event] ? 'bg-brand-600' : 'bg-slate-200'"
                            :disabled="!canManage"
                            @click="workspaceForm.events[event.event] = !workspaceForm.events[event.event]"
                        >
                            <span class="absolute top-0.5 h-4 w-4 rounded-full bg-white shadow transition-all" :class="workspaceForm.events[event.event] ? 'left-[1.15rem]' : 'left-0.5'" />
                        </button>
                    </li>
                </ul>
            </section>

            <section class="pw-card">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-[14px] font-semibold text-slate-900">Channels</h2>
                    <p class="mt-0.5 text-[12px] text-slate-500">Where alerts are delivered.</p>
                </div>

                <div class="p-4">
                    <div class="rounded-lg border border-slate-200 p-3.5">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2.5">
                                <div>
                                    <p class="text-[12.5px] font-medium text-slate-900">Email</p>
                                    <p class="text-[11px] text-slate-500">All verified members</p>
                                </div>
                            </div>
                            <span class="text-[11px] font-medium text-emerald-700">Active</span>
                        </div>
                        <p class="mt-2.5 text-[11px] text-slate-500">Mailer: <span class="font-mono">{{ mailer }}</span></p>
                    </div>

                    <div class="mt-3 space-y-2">
                        <div v-for="channel in channels" :key="channel.id" class="rounded-lg border border-slate-200 p-3.5">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-center gap-2.5">
                                    <AppIcon :name="channel.type === 'telegram' ? 'send' : 'plug'" class="h-4 w-4 text-slate-400" />
                                    <div>
                                        <p class="text-[12.5px] font-medium text-slate-900">{{ channel.name }}</p>
                                        <p class="text-[11px] capitalize text-slate-500">{{ channel.type }} · {{ channel.is_enabled ? 'enabled' : 'disabled' }} · {{ channel.verified ? 'verified' : 'not verified' }}</p>
                                    </div>
                                </div>
                                <span class="h-2 w-2 rounded-full" :class="channel.is_enabled ? 'bg-emerald-500' : 'bg-slate-300'" />
                            </div>

                            <div v-if="canManage" class="mt-2.5 flex items-center gap-1 border-t border-slate-100 pt-2.5">
                                <button type="button" class="pw-btn-ghost !px-2 !py-1 text-[11.5px]" @click="test(channel)">Test</button>
                                <button type="button" class="pw-btn-ghost !px-2 !py-1 text-[11.5px]" @click="toggle(channel)">{{ channel.is_enabled ? 'Disable' : 'Enable' }}</button>
                                <button type="button" class="pw-btn-ghost !px-2 !py-1 text-[11.5px] text-red-600 hover:bg-red-50" @click="removeTarget = channel">Remove</button>
                            </div>
                        </div>
                    </div>

                    <button v-if="canManage" type="button" class="pw-btn-secondary mt-3 w-full" @click="channelOpen = true">
                        <AppIcon name="plus" class="h-4 w-4" />
                        Add channel
                    </button>
                </div>
            </section>
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-2">
            <section class="pw-card">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                    <div>
                        <h2 class="text-[14px] font-semibold text-slate-900">My delivery preferences</h2>
                        <p class="mt-0.5 text-[12px] text-slate-500">Applies to your account.</p>
                    </div>
                    <button type="button" class="pw-btn-secondary !px-2.5 !py-1.5 text-[12px]" :disabled="preferenceForm.processing" @click="savePreferences">Save</button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-slate-50/70">
                            <tr>
                                <th class="pw-th">Event</th>
                                <th class="pw-th text-center">Email</th>
                                <th class="pw-th text-center">Telegram</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="preference in preferenceForm.preferences" :key="preference.event">
                                <td class="pw-td text-[12.5px]">{{ events.find((event) => event.event === preference.event)?.label }}</td>
                                <td class="pw-td text-center">
                                    <input v-model="preference.email_enabled" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" />
                                </td>
                                <td class="pw-td text-center">
                                    <input v-model="preference.telegram_enabled" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="pw-card">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-[14px] font-semibold text-slate-900">Recent deliveries</h2>
                    <p class="mt-0.5 text-[12px] text-slate-500">Last 25 attempts.</p>
                </div>

                <div v-if="logs.length" class="max-h-[26rem] overflow-y-auto">
                    <ul class="divide-y divide-slate-100">
                        <li v-for="log in logs" :key="log.id" class="flex items-start justify-between gap-3 px-5 py-3">
                            <div class="min-w-0">
                                <p class="truncate text-[12.5px] font-medium text-slate-900">{{ log.event.replaceAll('_', ' ') }}</p>
                                <p class="truncate text-[11px] text-slate-500">{{ log.channel_type }} · {{ log.recipient }}</p>
                            </div>
                            <div class="text-right">
                                <span class="text-[11px] font-medium capitalize" :class="log.status === 'sent' ? 'text-emerald-700' : log.status === 'failed' ? 'text-red-700' : 'text-amber-700'">{{ log.status }}</span>
                                <p class="mt-1 text-[10.5px] text-slate-400">{{ formatDateTime(log.sent_at ?? log.created_at) }}</p>
                            </div>
                        </li>
                    </ul>
                </div>
                <p v-else class="px-5 py-8 text-center text-[12.5px] text-slate-500">No notifications delivered yet.</p>
            </section>
        </div>

        <Modal v-model:open="channelOpen" title="Add notification channel" description="Credentials are encrypted." width="sm">
            <form class="space-y-4" @submit.prevent="addChannel">
                <div>
                    <label class="pw-label" for="channel-name">Channel name</label>
                    <input id="channel-name" v-model="channelForm.name" type="text" required class="pw-input" :class="{ 'pw-input-error': channelForm.errors.name }" />
                    <p v-if="channelForm.errors.name" class="pw-error">{{ channelForm.errors.name }}</p>
                </div>

                <div>
                    <label class="pw-label" for="channel-type">Type</label>
                    <select id="channel-type" v-model="channelForm.type" class="pw-select">
                        <option value="telegram">Telegram</option>
                        <option value="webhook">Webhook (Slack, Discord, HTTP)</option>
                    </select>
                    <p v-if="channelForm.errors.type" class="pw-error">{{ channelForm.errors.type }}</p>
                </div>

                <template v-if="channelForm.type === 'telegram'">
                    <div>
                        <label class="pw-label" for="bot-token">Bot token</label>
                        <input id="bot-token" v-model="channelForm.bot_token" type="password" autocomplete="off" class="pw-input font-mono text-[12px]" placeholder="123456:ABC…" />
                        <p v-if="channelForm.errors.bot_token" class="pw-error">{{ channelForm.errors.bot_token }}</p>
                    </div>
                    <div>
                        <label class="pw-label" for="chat-id">Chat ID</label>
                        <input id="chat-id" v-model="channelForm.chat_id" type="text" class="pw-input font-mono text-[12px]" placeholder="-1001234567890" />
                        <p v-if="channelForm.errors.chat_id" class="pw-error">{{ channelForm.errors.chat_id }}</p>
                    </div>
                </template>

                <template v-else>
                    <div>
                        <label class="pw-label" for="webhook-url">Webhook URL</label>
                        <input id="webhook-url" v-model="channelForm.webhook_url" type="url" class="pw-input font-mono text-[12px]" placeholder="https://hooks.slack.com/services/…" />
                        <p v-if="channelForm.errors.webhook_url" class="pw-error">{{ channelForm.errors.webhook_url }}</p>
                    </div>
                    <div>
                        <label class="pw-label" for="webhook-secret">Signing secret <span class="font-normal text-slate-400">optional</span></label>
                        <input id="webhook-secret" v-model="channelForm.webhook_secret" type="password" autocomplete="off" class="pw-input font-mono text-[12px]" />
                        <p class="mt-1.5 text-[11.5px] text-slate-500">Adds an HMAC SHA256 signature header.</p>
                        <p v-if="channelForm.errors.webhook_secret" class="pw-error">{{ channelForm.errors.webhook_secret }}</p>
                    </div>
                </template>

                <button type="submit" class="pw-btn-primary w-full" :disabled="channelForm.processing">
                    {{ channelForm.processing ? 'Adding…' : 'Add channel' }}
                </button>
            </form>
        </Modal>

        <ConfirmDialog
            :open="removeTarget !== null"
            title="Remove channel"
            :message="`Remove ${removeTarget?.name}? Alerts stop for this channel.`"
            confirm-label="Remove channel"
            :processing="removing"
            @update:open="removeTarget = null"
            @confirm="remove"
        />
    </AppLayout>
</template>
