<script setup lang="ts">
withDefaults(
    defineProps<{
        label: string;
        value: string | number;
        hint?: string;
        icon?: string;
        tone?: 'neutral' | 'success' | 'danger' | 'warning';
    }>(),
    { tone: 'neutral' },
);
</script>

<template>
    <div class="pw-card p-5">
        <p class="text-[12px] font-medium text-slate-500">{{ label }}</p>
        <p class="mt-2 text-[28px] font-semibold leading-none tracking-tight text-slate-900 tabular-nums">{{ value }}</p>
        <p v-if="hint" class="mt-3 text-[12px] text-slate-500">{{ hint }}</p>
    </div>
</template>
