<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import AppIcon from '@/Components/AppIcon.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import EmptyState from '@/Components/EmptyState.vue';
import PageHeader from '@/Components/PageHeader.vue';
import type { SharedData } from '@/types';
import { copyToClipboard, formatDateTime } from '@/lib/format';

interface PageRow {
    id: string;
    name: string;
    slug: string;
    is_public: boolean;
    monitors_count: number;
    public_url: string;
    updated_at: string | null;
}

const props = defineProps<{
    pages: PageRow[];
    canManage: boolean;
}>();

const page = usePage<SharedData>();
const slug = computed(() => page.props.currentWorkspace?.slug ?? '');
const target = ref<PageRow | null>(null);
const deleting = ref(false);
const copied = ref<string | null>(null);

function destroy(): void {
    if (!target.value) {
        return;
    }

    deleting.value = true;
    router.delete(`/workspaces/${slug.value}/status-pages/${target.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = false;
            target.value = null;
        },
    });
}

async function copy(url: string): Promise<void> {
    await copyToClipboard(url);
    copied.value = url;
    window.setTimeout(() => (copied.value = null), 2000);
}
</script>

<template>
    <Head title="Status pages" />

    <AppLayout>
        <PageHeader title="Status pages" description="Public, read-only availability pages for your customers.">
            <template #actions>
                <Link v-if="canManage" :href="`/workspaces/${slug}/status-pages/create`" class="pw-btn-primary">
                    <AppIcon name="plus" class="h-4 w-4" />
                    New status page
                </Link>
            </template>
        </PageHeader>

        <div v-if="pages.length" class="mt-6 grid gap-4 md:grid-cols-2">
            <article v-for="item in pages" :key="item.id" class="pw-card p-5">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <h2 class="truncate text-[14px] font-semibold text-slate-900">{{ item.name }}</h2>
                            <span
                                class="rounded-full px-2 py-0.5 text-[10.5px] font-medium"
                                :class="item.is_public ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600'"
                            >
                                {{ item.is_public ? 'Public' : 'Private' }}
                            </span>
                        </div>
                        <p class="mt-1 text-[12px] text-slate-500">{{ item.monitors_count }} monitors · updated {{ formatDateTime(item.updated_at) }}</p>
                    </div>
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-50 text-slate-500">
                        <AppIcon name="globe" class="h-4.5 w-4.5" />
                    </span>
                </div>

                <div class="mt-4 flex items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                    <span class="min-w-0 flex-1 truncate font-mono text-[11px] text-slate-600">/status/{{ item.slug }}</span>
                    <a :href="item.public_url" target="_blank" rel="noreferrer" class="rounded p-1 text-slate-500 hover:bg-white hover:text-slate-800" title="Open status page">
                        <AppIcon name="external-link" class="h-3.5 w-3.5" />
                    </a>
                    <button type="button" class="rounded p-1 text-slate-500 hover:bg-white hover:text-slate-800" title="Copy URL" @click="copy(item.public_url)">
                        <AppIcon :name="copied === item.public_url ? 'check' : 'copy'" class="h-3.5 w-3.5" />
                    </button>
                </div>

                <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-4">
                    <span class="text-[11.5px] text-slate-500">{{ item.is_public ? 'Visible to anyone with the link' : 'Only workspace members' }}</span>
                    <div class="flex items-center gap-1">
                        <Link v-if="canManage" :href="`/workspaces/${slug}/status-pages/${item.id}/edit`" class="pw-btn-secondary !px-2.5 !py-1.5 text-[12px]">
                            <AppIcon name="edit" class="h-3.5 w-3.5" />
                            Edit
                        </Link>
                        <button v-if="canManage" type="button" class="pw-btn-ghost !px-2 !py-1.5 text-red-600 hover:bg-red-50" @click="target = item" aria-label="Delete status page">
                            <AppIcon name="trash" class="h-3.5 w-3.5" />
                        </button>
                    </div>
                </div>
            </article>
        </div>

        <section v-else class="mt-6 pw-card">
            <EmptyState
                title="No status pages yet"
                description="Publish a status page to share uptime and incident history with your customers without exposing monitor configuration."
                icon="globe"
            >
                <Link v-if="canManage" :href="`/workspaces/${slug}/status-pages/create`" class="pw-btn-primary">
                    <AppIcon name="plus" class="h-4 w-4" />
                    Create status page
                </Link>
            </EmptyState>
        </section>

        <ConfirmDialog
            :open="target !== null"
            title="Delete status page"
            :message="`Delete “${target?.name}”? The public URL will stop working immediately.`"
            confirm-label="Delete status page"
            :processing="deleting"
            @update:open="target = null"
            @confirm="destroy"
        />
    </AppLayout>
</template>
