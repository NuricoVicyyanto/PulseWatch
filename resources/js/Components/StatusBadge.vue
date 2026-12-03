<script setup lang="ts">
import { computed } from 'vue';

type Status = 'operational' | 'degraded' | 'down' | 'recovering' | 'paused';

const props = defineProps<{ status: Status; label?: string }>();

const config: Record<Status, { label: string; classes: string; dot: string }> = {
    operational: { label: 'Operational', classes: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20', dot: 'bg-emerald-500' },
    degraded: { label: 'Degraded', classes: 'bg-amber-50 text-amber-700 ring-amber-600/20', dot: 'bg-amber-500' },
    down: { label: 'Down', classes: 'bg-red-50 text-red-700 ring-red-600/20', dot: 'bg-red-500' },
    recovering: { label: 'Recovering', classes: 'bg-sky-50 text-sky-700 ring-sky-600/20', dot: 'bg-sky-500' },
    paused: { label: 'Paused', classes: 'bg-slate-100 text-slate-600 ring-slate-500/20', dot: 'bg-slate-400' },
};

const current = computed(() => config[props.status]);
</script>

<template>
    <span
        class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-medium ring-1 ring-inset"
        :class="current.classes"
    >
        <span class="h-1.5 w-1.5 rounded-full" :class="current.dot" />
        {{ label ?? current.label }}
    </span>
</template>
