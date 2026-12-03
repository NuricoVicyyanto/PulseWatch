<script setup lang="ts">
defineProps<{
    title: string;
    description?: string;
}>();
</script>

<template>
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="text-[24px] font-semibold tracking-tight text-slate-900">{{ title }}</h1>
            <p v-if="description" class="mt-1 max-w-2xl text-[13.5px] leading-relaxed text-slate-500">
                {{ description }}
            </p>
        </div>
        <div v-if="$slots.actions" class="flex shrink-0 items-center gap-2">
            <slot name="actions" />
        </div>
    </div>
</template>
