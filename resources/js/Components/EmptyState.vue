<script setup lang="ts">
import AppIcon from '@/Components/AppIcon.vue';

defineProps<{
    title: string;
    description?: string;
    icon?: 'monitor' | 'alert' | 'activity' | 'globe';
}>();
</script>

<template>
    <div class="flex flex-col items-center justify-center px-6 py-14 text-center">
        <span class="flex h-12 w-12 items-center justify-center rounded-xl border border-slate-200 bg-slate-50 text-slate-400">
            <AppIcon :name="icon ?? 'monitor'" class="h-6 w-6" />
        </span>
        <h3 class="mt-4 text-[14px] font-semibold text-slate-900">{{ title }}</h3>
        <p v-if="description" class="mt-1.5 max-w-sm text-[13px] leading-relaxed text-slate-500">
            {{ description }}
        </p>
        <div class="mt-5">
            <slot />
        </div>
    </div>
</template>
