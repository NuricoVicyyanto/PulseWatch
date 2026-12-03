<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import AppIcon from '@/Components/AppIcon.vue';
import type { SharedData } from '@/types';

defineEmits<{ 'toggle-sidebar': [] }>();

const page = usePage<SharedData>();
const user = computed(() => page.props.auth.user);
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
                Personal workspace
                <span class="mx-1.5 text-slate-300">/</span>
                <span class="text-slate-900">Overview</span>
            </p>
        </div>

        <a
            href="/health"
            target="_blank"
            rel="noreferrer"
            class="hidden items-center gap-2 rounded-full border border-slate-200 px-3 py-1.5 text-[12px] font-medium text-slate-600 hover:bg-slate-50 sm:flex"
        >
            <span class="relative flex h-2 w-2">
                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-60" />
                <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-500" />
            </span>
            System status
        </a>

        <button
            type="button"
            class="hidden rounded-md p-2 text-slate-500 hover:bg-slate-100 sm:block"
            disabled
            aria-label="Notifications"
            title="Notifications arrive in a later phase"
        >
            <AppIcon name="bell" class="h-5 w-5" />
        </button>

        <div class="flex items-center gap-2.5 border-l border-slate-200 pl-3">
            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-slate-900 text-[11px] font-semibold text-white">
                {{ initials }}
            </span>
            <div class="hidden leading-tight sm:block">
                <p class="text-[12px] font-medium text-slate-900">{{ user?.name ?? 'Guest' }}</p>
                <p class="text-[11px] text-slate-500">{{ user?.email ?? 'Not signed in' }}</p>
            </div>
        </div>
    </header>
</template>
