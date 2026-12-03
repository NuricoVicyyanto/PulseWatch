<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import AppIcon from '@/Components/AppIcon.vue';
import type { SharedData } from '@/types';

defineEmits<{ 'toggle-sidebar': [] }>();

const page = usePage<SharedData>();
const user = computed(() => page.props.auth.user);
const workspace = computed(() => page.props.currentWorkspace);
const menuOpen = ref(false);

const initials = computed(() => {
    if (!user.value) {
        return 'PW';
    }

    return user.value.name
        .split(' ')
        .map((part) => part[0])
        .join('')
        .slice(0, 2)
        .toUpperCase();
});

const section = computed(() => {
    const path = page.url.split('?')[0];

    if (path.startsWith('/admin')) {
        return 'Administration';
    }

    const segments = path.split('/').filter(Boolean);
    const known: Record<string, string> = {
        monitors: 'Monitors',
        incidents: 'Incidents',
        'status-pages': 'Status pages',
        analytics: 'Analytics',
        team: 'Team members',
        notifications: 'Notifications',
        integrations: 'Integrations',
        subscription: 'Subscription',
        settings: 'Settings',
        'audit-logs': 'Audit logs',
    };

    for (const segment of segments) {
        if (known[segment]) {
            return known[segment];
        }
    }

    return 'Overview';
});

function logout(): void {
    router.post('/logout');
}
</script>

<template>
    <header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-slate-200 bg-white/90 px-4 backdrop-blur sm:px-6 lg:px-8">
        <button
            type="button"
            class="rounded-md p-2 text-slate-600 hover:bg-slate-100 lg:hidden"
            @click="$emit('toggle-sidebar')"
            aria-label="Open navigation"
        >
            <AppIcon name="menu" class="h-5 w-5" />
        </button>

        <div class="min-w-0 flex-1">
            <p class="truncate text-[13px] font-medium text-slate-500">
                {{ workspace?.name ?? 'PulseWatch' }}
                <span class="mx-1.5 text-slate-300">/</span>
                <span class="text-slate-900">{{ section }}</span>
            </p>
        </div>

        <Link
            href="/health"
            target="_blank"
            class="hidden items-center gap-2 rounded-full border border-slate-200 px-3 py-1.5 text-[12px] font-medium text-slate-600 hover:bg-slate-50 sm:flex"
        >
            <span class="relative flex h-2 w-2">
                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-60" />
                <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-500" />
            </span>
            System status
        </Link>

        <div class="relative">
            <button
                type="button"
                class="flex items-center gap-2.5 rounded-lg border-l border-slate-200 pl-3 pw-focus"
                @click="menuOpen = !menuOpen"
            >
                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-slate-900 text-[11px] font-semibold text-white">
                    {{ initials }}
                </span>
                <span class="hidden text-left leading-tight sm:block">
                    <span class="block text-[12px] font-medium text-slate-900">{{ user?.name ?? 'Guest' }}</span>
                    <span class="block text-[11px] text-slate-500">{{ user?.email ?? 'Not signed in' }}</span>
                </span>
                <AppIcon name="chevron-down" class="hidden h-4 w-4 text-slate-400 sm:block" />
            </button>

            <div
                v-if="menuOpen"
                class="absolute right-0 mt-2 w-56 overflow-hidden rounded-lg border border-slate-200 bg-white py-1 shadow-lg"
            >
                <div class="border-b border-slate-100 px-3 py-2.5">
                    <p class="truncate text-[12.5px] font-medium text-slate-900">{{ user?.name }}</p>
                    <p class="truncate text-[11.5px] text-slate-500">{{ user?.email }}</p>
                </div>

                <Link
                    v-if="workspace"
                    :href="`/workspaces/${workspace.slug}/settings`"
                    class="flex items-center gap-2 px-3 py-2 text-[12.5px] text-slate-700 hover:bg-slate-50"
                    @click="menuOpen = false"
                >
                    <AppIcon name="settings" class="h-4 w-4 text-slate-400" />
                    Account settings
                </Link>

                <Link
                    v-if="user?.is_admin"
                    href="/admin"
                    class="flex items-center gap-2 px-3 py-2 text-[12.5px] text-slate-700 hover:bg-slate-50"
                    @click="menuOpen = false"
                >
                    <AppIcon name="shield" class="h-4 w-4 text-slate-400" />
                    Administration
                </Link>

                <button
                    type="button"
                    class="flex w-full items-center gap-2 border-t border-slate-100 px-3 py-2 text-left text-[12.5px] text-slate-700 hover:bg-slate-50"
                    @click="logout"
                >
                    <AppIcon name="arrow-left" class="h-4 w-4 text-slate-400" />
                    Sign out
                </button>
            </div>
        </div>
    </header>
</template>
