<script setup lang="ts">
import { computed } from 'vue';

interface Bar {
    date: string;
    count: number;
}

const props = defineProps<{ data: Bar[] }>();

const max = computed(() => Math.max(1, ...props.data.map((item) => item.count)));
const total = computed(() => props.data.reduce((sum, item) => sum + item.count, 0));
</script>

<template>
    <div>
        <div v-if="total > 0" class="flex h-40 items-end gap-[3px]">
            <div
                v-for="item in data"
                :key="item.date"
                class="group relative flex-1 rounded-t bg-brand-500/70 transition-colors hover:bg-brand-600"
                :style="{ height: `${Math.max(4, (item.count / max) * 100)}%` }"
            >
                <span class="pointer-events-none absolute -top-7 left-1/2 -translate-x-1/2 whitespace-nowrap rounded bg-slate-900 px-1.5 py-0.5 text-[10px] text-white opacity-0 transition-opacity group-hover:opacity-100">
                    {{ item.count }} on {{ new Date(`${item.date}T00:00:00`).toLocaleDateString('en', { month: 'short', day: 'numeric' }) }}
                </span>
            </div>
        </div>

        <div v-else class="flex h-40 items-center justify-center rounded-lg border border-dashed border-slate-200 bg-slate-50">
            <p class="text-[12px] text-slate-500">No incidents in this period.</p>
        </div>

        <div v-if="total > 0" class="mt-2 flex justify-between text-[10.5px] text-slate-400">
            <span>{{ new Date(`${data[0]?.date}T00:00:00`).toLocaleDateString('en', { month: 'short', day: 'numeric' }) }}</span>
            <span>{{ new Date(`${data[data.length - 1]?.date}T00:00:00`).toLocaleDateString('en', { month: 'short', day: 'numeric' }) }}</span>
        </div>
    </div>
</template>
