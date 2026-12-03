<script setup lang="ts">
import AppIcon from '@/Components/AppIcon.vue';

withDefaults(
    defineProps<{
        label: string;
        value: string | number;
        hint?: string;
        icon?: 'monitor' | 'check' | 'alert' | 'activity' | 'chart';
        tone?: 'neutral' | 'success' | 'danger' | 'warning';
    }>(),
    { tone: 'neutral', icon: 'monitor' },
);

const tones = {
    neutral: 'bg-slate-50 text-slate-500',
    success: 'bg-emerald-50 text-emerald-600',
    danger: 'bg-red-50 text-red-600',
    warning: 'bg-amber-50 text-amber-600',
} as const;
</script>

<template>
    <div class="pw-card p-5">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="text-[12px] font-medium uppercase tracking-wide text-slate-500">{{ label }}</p>
                <p class="mt-2 text-[28px] font-semibold leading-none tracking-tight text-slate-900">{{ value }}</p>
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg" :class="tones[tone]">
                <AppIcon :name="icon" class="h-4.5 w-4.5" />
            </span>
        </div>
        <p v-if="hint" class="mt-3 text-[12px] text-slate-500">{{ hint }}</p>
    </div>
</template>
