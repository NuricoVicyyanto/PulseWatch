<script setup lang="ts">
withDefaults(
    defineProps<{
        variant?: 'light' | 'dark';
        size?: 'sm' | 'md' | 'lg';
        wordmark?: boolean;
    }>(),
    { variant: 'light', size: 'md', wordmark: true },
);

const markSize = {
    sm: 'h-7 w-7',
    md: 'h-8 w-8',
    lg: 'h-10 w-10',
};

const textSize = {
    sm: 'text-[13.5px]',
    md: 'text-[15px]',
    lg: 'text-[18px]',
};
</script>

<template>
    <span class="inline-flex items-center gap-2.5">
        <img src="/brand/logo-mark.svg" :class="markSize[size]" alt="" />
        <span
            v-if="wordmark"
            class="font-semibold tracking-tight"
            :class="[textSize[size], variant === 'dark' ? 'text-white' : 'text-slate-900']"
        >
            PulseWatch
        </span>
    </span>
</template>
