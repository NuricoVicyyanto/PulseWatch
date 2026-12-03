<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppIcon from '@/Components/AppIcon.vue';

defineProps<{ open: boolean }>();
defineEmits<{ close: [] }>();

interface NavItem {
    label: string;
    icon: 'grid' | 'monitor' | 'alert' | 'globe' | 'chart' | 'users' | 'bell' | 'plug' | 'credit-card' | 'settings';
    href?: string;
    soon?: boolean;
}

interface NavGroup {
    label: string;
    items: NavItem[];
}

const groups: NavGroup[] = [
    {
        label: 'Workspace',
        items: [
            { label: 'Overview', icon: 'grid', href: '/' },
            { label: 'Monitors', icon: 'monitor', soon: true },
            { label: 'Incidents', icon: 'alert', soon: true },
            { label: 'Status pages', icon: 'globe', soon: true },
            { label: 'Analytics', icon: 'chart', soon: true },
        ],
    },
    {
        label: 'Management',
        items: [
            { label: 'Team members', icon: 'users', soon: true },
            { label: 'Notifications', icon: 'bell', soon: true },
            { label: 'Integrations', icon: 'plug', soon: true },
            { label: 'Subscription', icon: 'credit-card', soon: true },
            { label: 'Settings', icon: 'settings', soon: true },
        ],
    },
];

const page = usePage();
const currentUrl = computed(() => page.url.split('?')[0]);

function isActive(href?: string): boolean {
    if (!href) {
        return false;
    }

    return href === '/' ? currentUrl.value === '/' : currentUrl.value.startsWith(href);
}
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
            <Link href="/" class="flex items-center gap-2.5 pw-focus rounded-md">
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

        <div class="px-3 pt-4">
            <button
                type="button"
                class="flex w-full items-center justify-between rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-left hover:bg-slate-100 pw-focus"
            >
                <span class="flex min-w-0 items-center gap-2.5">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-slate-900 text-[11px] font-semibold text-white">
                        PW
                    </span>
                    <span class="min-w-0">
                        <span class="block truncate text-[13px] font-medium text-slate-900">Personal workspace</span>
                        <span class="block text-[11px] text-slate-500">Free plan</span>
                    </span>
                </span>
                <AppIcon name="chevron-down" class="h-4 w-4 shrink-0 text-slate-400" />
            </button>
        </div>

        <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-5">
            <div v-for="group in groups" :key="group.label">
                <p class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                    {{ group.label }}
                </p>

                <ul class="space-y-0.5">
                    <li v-for="item in group.items" :key="item.label">
                        <Link
                            v-if="item.href"
                            :href="item.href"
                            class="flex items-center gap-3 rounded-md px-3 py-2 text-[13px] font-medium transition-colors pw-focus"
                            :class="
                                isActive(item.href)
                                    ? 'bg-brand-50 text-brand-800'
                                    : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900'
                            "
                        >
                            <AppIcon
                                :name="item.icon"
                                class="h-4.5 w-4.5"
                                :class="isActive(item.href) ? 'text-brand-600' : 'text-slate-400'"
                            />
                            {{ item.label }}
                        </Link>

                        <span
                            v-else
                            class="flex cursor-not-allowed items-center gap-3 rounded-md px-3 py-2 text-[13px] font-medium text-slate-400"
                            :title="`${item.label} arrives in a later phase`"
                        >
                            <AppIcon :name="item.icon" class="h-4.5 w-4.5 text-slate-300" />
                            {{ item.label }}
                            <span class="ml-auto rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium uppercase tracking-wide text-slate-400">
                                Soon
                            </span>
                        </span>
                    </li>
                </ul>
            </div>
        </nav>

        <div class="border-t border-slate-200 p-3">
            <div class="rounded-lg bg-slate-50 p-3">
                <div class="flex items-center justify-between text-[12px]">
                    <span class="font-medium text-slate-700">Free plan</span>
                    <span class="text-slate-500">0 / 5 monitors</span>
                </div>
                <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-200">
                    <div class="h-full w-0 rounded-full bg-brand-500" />
                </div>
                <button
                    type="button"
                    class="mt-3 w-full rounded-md border border-slate-200 bg-white px-2.5 py-1.5 text-[12px] font-medium text-slate-700 hover:bg-slate-50"
                    disabled
                >
                    Upgrade plan
                </button>
            </div>
        </div>
    </aside>
</template>
