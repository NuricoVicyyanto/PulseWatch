<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import AppIcon from '@/Components/AppIcon.vue';
import type { SharedData } from '@/types';

defineProps<{ open: boolean }>();
defineEmits<{ close: [] }>();

interface NavItem {
    label: string;
    icon: 'grid' | 'monitor' | 'alert' | 'globe' | 'chart' | 'users' | 'bell' | 'plug' | 'credit-card' | 'settings';
    path: string;
}

const page = usePage<SharedData>();
const workspace = computed(() => page.props.currentWorkspace);
const switcherOpen = ref(false);

const workspaceNav = computed<NavItem[]>(() => {
    if (!workspace.value) {
        return [];
    }

    const base = `/workspaces/${workspace.value.slug}`;

    return [
        { label: 'Overview', icon: 'grid', path: base },
        { label: 'Monitors', icon: 'monitor', path: `${base}/monitors` },
        { label: 'Incidents', icon: 'alert', path: `${base}/incidents` },
        { label: 'Status pages', icon: 'globe', path: `${base}/status-pages` },
        { label: 'Analytics', icon: 'chart', path: `${base}/analytics` },
    ];
});

const managementNav = computed<NavItem[]>(() => {
    if (!workspace.value) {
        return [];
    }

    const base = `/workspaces/${workspace.value.slug}`;

    return [
        { label: 'Team members', icon: 'users', path: `${base}/team` },
        { label: 'Notifications', icon: 'bell', path: `${base}/notifications` },
        { label: 'Integrations', icon: 'plug', path: `${base}/integrations` },
        { label: 'Subscription', icon: 'credit-card', path: `${base}/subscription` },
        { label: 'Settings', icon: 'settings', path: `${base}/settings` },
    ];
});

function isActive(path: string): boolean {
    const url = page.url.split('?')[0];

    if (path.endsWith('/monitors') || path.endsWith('/incidents') || path.endsWith('/status-pages') || path.endsWith('/analytics')) {
        return url.startsWith(path);
    }

    return url === path;
}

const usagePercent = computed(() => {
    if (!workspace.value || workspace.value.monitors_limit === 0) {
        return 0;
    }

    return Math.min(100, Math.round((workspace.value.monitors_used / workspace.value.monitors_limit) * 100));
});
</script>

<template>
    <div
        class="fixed inset-0 z-40 bg-slate-900/40 transition-opacity lg:hidden"
        :class="open ? 'opacity-100' : 'pointer-events-none opacity-0'"
        @click="$emit('close')"
    />

    <aside
        class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col border-r border-slate-200 bg-white transition-transform duration-200 lg:translate-x-0"
        :class="open ? 'translate-x-0' : '-translate-x-full'"
        aria-label="Primary navigation"
    >
        <div class="flex h-16 items-center justify-between border-b border-slate-200 px-5">
            <Link href="/" class="flex items-center gap-2.5 rounded-md pw-focus">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-600 text-white">
                    <AppIcon name="activity" class="h-4.5 w-4.5" />
                </span>
                <span class="text-[15px] font-semibold tracking-tight text-slate-900">PulseWatch</span>
            </Link>

            <button
                type="button"
                class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100 lg:hidden"
                @click="$emit('close')"
                aria-label="Close navigation"
            >
                <AppIcon name="x" class="h-5 w-5" />
            </button>
        </div>

        <div class="relative px-3 pt-4">
            <button
                type="button"
                class="flex w-full items-center justify-between rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-left hover:bg-slate-100 pw-focus"
                :disabled="!workspace"
                @click="switcherOpen = !switcherOpen"
            >
                <span class="flex min-w-0 items-center gap-2.5">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-slate-900 text-[11px] font-semibold uppercase text-white">
                        {{ workspace?.name?.slice(0, 2) ?? 'PW' }}
                    </span>
                    <span class="min-w-0">
                        <span class="block truncate text-[13px] font-medium text-slate-900">
                            {{ workspace?.name ?? 'No workspace' }}
                        </span>
                        <span class="block text-[11px] capitalize text-slate-500">
                            {{ workspace ? `${workspace.plan.name} plan` : 'Create a workspace' }}
                        </span>
                    </span>
                </span>
                <AppIcon name="chevron-down" class="h-4 w-4 shrink-0 text-slate-400" :class="switcherOpen ? 'rotate-180' : ''" />
            </button>

            <div
                v-if="switcherOpen"
                class="absolute inset-x-3 top-[4.4rem] z-50 overflow-hidden rounded-lg border border-slate-200 bg-white py-1 shadow-lg"
            >
                <Link
                    v-for="item in page.props.auth.workspaces"
                    :key="item.id"
                    :href="`/workspaces/${item.slug}`"
                    class="flex items-center justify-between px-3 py-2 text-[12.5px] text-slate-700 hover:bg-slate-50"
                    @click="switcherOpen = false"
                >
                    <span class="truncate">{{ item.name }}</span>
                    <span v-if="item.slug === workspace?.slug" class="text-brand-600">
                        <AppIcon name="check" class="h-4 w-4" />
                    </span>
                </Link>
                <div class="mt-1 border-t border-slate-100 pt-1">
                    <Link
                        href="/workspaces/create"
                        class="flex items-center gap-2 px-3 py-2 text-[12.5px] font-medium text-brand-700 hover:bg-brand-50"
                        @click="switcherOpen = false"
                    >
                        <AppIcon name="plus" class="h-4 w-4" />
                        New workspace
                    </Link>
                </div>
            </div>
        </div>

        <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-5">
            <template v-if="workspace">
                <div>
                    <p class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Workspace</p>
                    <ul class="space-y-0.5">
                        <li v-for="item in workspaceNav" :key="item.label">
                            <Link
                                :href="item.path"
                                class="flex items-center gap-3 rounded-md px-3 py-2 text-[13px] font-medium transition-colors pw-focus"
                                :class="isActive(item.path) ? 'bg-brand-50 text-brand-800' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900'"
                            >
                                <AppIcon :name="item.icon" class="h-4.5 w-4.5" :class="isActive(item.path) ? 'text-brand-600' : 'text-slate-400'" />
                                {{ item.label }}
                            </Link>
                        </li>
                    </ul>
                </div>

                <div>
                    <p class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Management</p>
                    <ul class="space-y-0.5">
                        <li v-for="item in managementNav" :key="item.label">
                            <Link
                                :href="item.path"
                                class="flex items-center gap-3 rounded-md px-3 py-2 text-[13px] font-medium transition-colors pw-focus"
                                :class="isActive(item.path) ? 'bg-brand-50 text-brand-800' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900'"
                            >
                                <AppIcon :name="item.icon" class="h-4.5 w-4.5" :class="isActive(item.path) ? 'text-brand-600' : 'text-slate-400'" />
                                {{ item.label }}
                            </Link>
                        </li>
                    </ul>
                </div>

                <div v-if="page.props.auth.user?.is_admin">
                    <p class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">System</p>
                    <Link
                        href="/admin"
                        class="flex items-center gap-3 rounded-md px-3 py-2 text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900"
                    >
                        <AppIcon name="shield" class="h-4.5 w-4.5 text-slate-400" />
                        Administration
                    </Link>
                </div>
            </template>
        </nav>

        <div v-if="workspace" class="border-t border-slate-200 p-3">
            <div class="rounded-lg bg-slate-50 p-3">
                <div class="flex items-center justify-between text-[12px]">
                    <span class="font-medium capitalize text-slate-700">{{ workspace.plan.name }} plan</span>
                    <span class="text-slate-500">{{ workspace.monitors_used }} / {{ workspace.monitors_limit }} monitors</span>
                </div>
                <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-200">
                    <div class="h-full rounded-full bg-brand-500 transition-all" :style="{ width: `${usagePercent}%` }" />
                </div>
                <Link
                    :href="`/workspaces/${workspace.slug}/subscription`"
                    class="mt-3 block w-full rounded-md border border-slate-200 bg-white px-2.5 py-1.5 text-center text-[12px] font-medium text-slate-700 hover:bg-slate-50"
                >
                    Manage plan
                </Link>
            </div>
        </div>
    </aside>
</template>
