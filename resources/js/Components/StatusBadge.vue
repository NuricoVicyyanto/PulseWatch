<script setup lang="ts">
import { computed } from 'vue';

type Status = 'operational' | 'degraded' | 'down' | 'recovering' | 'paused' | 'maintenance';

const props = defineProps<{ status: Status; label?: string }>();

const config: Record<Status, { label: string; text: string; dot: string }> = {
    operational: { label: 'Operational', text: 'text-emerald-700', dot: 'bg-emerald-500' },
    degraded: { label: 'Degraded', text: 'text-amber-700', dot: 'bg-amber-500' },
    down: { label: 'Down', text: 'text-red-700', dot: 'bg-red-500' },
    recovering: { label: 'Recovering', text: 'text-sky-700', dot: 'bg-sky-500' },
    paused: { label: 'Paused', text: 'text-slate-500', dot: 'bg-slate-400' },
    maintenance: { label: 'Maintenance', text: 'text-sky-700', dot: 'bg-sky-500' },
};

const current = computed(() => config[props.status]);
</script>

<template>
    <span class="inline-flex items-center gap-1.5 text-[12px] font-medium capitalize" :class="current.text">
        <span class="h-1.5 w-1.5 rounded-full" :class="current.dot" />
        {{ label ?? current.label }}
    </span>
</template>
