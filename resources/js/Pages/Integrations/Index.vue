<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import AppIcon from '@/Components/AppIcon.vue';
import PageHeader from '@/Components/PageHeader.vue';
import type { SharedData } from '@/types';

const props = defineProps<{
    integrations: Array<{ key: string; name: string; description: string; status: string; detail: string }>;
    canManage: boolean;
}>();

const page = usePage<SharedData>();
const slug = computed(() => page.props.currentWorkspace?.slug ?? '');
</script>

<template>
    <Head title="Integrations" />

    <AppLayout>
        <PageHeader title="Integrations" description="Delivery channels and public surfaces connected to this workspace." />

        <div class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            <article v-for="integration in integrations" :key="integration.key" class="pw-card flex flex-col p-5">
                <div class="flex items-start justify-between gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-50 text-slate-600">
                        <AppIcon :name="integration.key === 'email' ? 'mail' : integration.key === 'telegram' ? 'send' : 'globe'" class="h-5 w-5" />
                    </span>
                    <span
                        class="rounded-full px-2 py-0.5 text-[10.5px] font-medium"
                        :class="integration.status === 'connected' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600'"
                    >
                        {{ integration.status === 'connected' ? 'Connected' : 'Not connected' }}
                    </span>
                </div>

                <h2 class="mt-4 text-[14px] font-semibold text-slate-900">{{ integration.name }}</h2>
                <p class="mt-1 flex-1 text-[12.5px] leading-relaxed text-slate-500">{{ integration.description }}</p>
                <p class="mt-3 rounded-md bg-slate-50 px-2.5 py-1.5 text-[11px] text-slate-500">{{ integration.detail }}</p>

                <Link
                    :href="integration.key === 'status_pages' ? `/workspaces/${slug}/status-pages` : `/workspaces/${slug}/notifications`"
                    class="pw-btn-secondary mt-4 w-full"
                >
                    {{ integration.key === 'status_pages' ? 'Manage status pages' : 'Manage notifications' }}
                </Link>
            </article>
        </div>

        <section class="mt-6 rounded-xl border border-slate-200 bg-white p-5">
            <div class="flex items-start gap-3">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-50 text-slate-500">
                    <AppIcon name="shield" class="h-4 w-4" />
                </span>
                <div>
                    <h2 class="text-[13.5px] font-semibold text-slate-900">Credentials are encrypted</h2>
                    <p class="mt-1 max-w-2xl text-[12.5px] leading-relaxed text-slate-500">
                        Telegram bot tokens are encrypted at rest with Laravel's encryption key and are never returned to the browser or written to logs. Rotate the bot token in BotFather and re-add the channel if it is compromised.
                    </p>
                </div>
            </div>
        </section>
    </AppLayout>
</template>
