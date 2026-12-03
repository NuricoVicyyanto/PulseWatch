<script setup lang="ts">
defineProps<{
    title: string;
    description?: string;
    icon?: string;
}>();
</script>

<template>
    <div class="flex flex-col items-center justify-center px-6 py-12 text-center">
        <h3 class="text-[14px] font-semibold text-slate-900">{{ title }}</h3>
        <p v-if="description" class="mt-1.5 max-w-sm text-[13px] leading-relaxed text-slate-500">
            {{ description }}
        </p>
        <div class="mt-5">
            <slot />
        </div>
    </div>
</template>
