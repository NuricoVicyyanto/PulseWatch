<script setup lang="ts">
import { computed } from 'vue';

type IconName =
    | 'activity'
    | 'alert'
    | 'bell'
    | 'chart'
    | 'check'
    | 'chevron-down'
    | 'credit-card'
    | 'globe'
    | 'grid'
    | 'menu'
    | 'monitor'
    | 'plug'
    | 'plus'
    | 'refresh'
    | 'server'
    | 'settings'
    | 'users'
    | 'x';

const props = withDefaults(
    defineProps<{
        name: IconName;
        class?: string;
    }>(),
    { class: 'h-5 w-5' },
);

const paths: Record<IconName, string[]> = {
    activity: ['M3 12h3l3 7 4-14 3 7h5'],
    alert: [
        'M12 9v4',
        'M12 17h.01',
        'M10.3 3.9 2.4 17.5A2 2 0 0 0 4.1 20.5h15.8a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z',
    ],
    bell: ['M18 8a6 6 0 1 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9', 'M10.3 21a2 2 0 0 0 3.4 0'],
    chart: ['M3 3v18h18', 'M7 15l4-5 3 3 5-7'],
    check: ['M20 6 9 17l-5-5'],
    'chevron-down': ['m6 9 6 6 6-6'],
    'credit-card': ['M2 7h20v12H2z', 'M2 11h20'],
    globe: ['M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20Z', 'M2 12h20', 'M12 2a15 15 0 0 1 0 20 15 15 0 0 1 0-20Z'],
    grid: ['M3 3h7v7H3z', 'M14 3h7v7h-7z', 'M14 14h7v7h-7z', 'M3 14h7v7H3z'],
    menu: ['M4 6h16', 'M4 12h16', 'M4 18h16'],
    monitor: ['M3 4h18v12H3z', 'M8 20h8', 'M12 16v4'],
    plug: ['M9 2v6', 'M15 2v6', 'M6 8h12v4a6 6 0 0 1-12 0z', 'M12 18v4'],
    plus: ['M12 5v14', 'M5 12h14'],
    refresh: ['M21 12a9 9 0 1 1-3-6.7', 'M21 3v6h-6'],
    server: ['M3 4h18v6H3z', 'M3 14h18v6H3z', 'M7 7h.01', 'M7 17h.01'],
    settings: [
        'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z',
        'M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1-1.6 1.7 1.7 0 0 0-1.9.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.9 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.6-1 1.7 1.7 0 0 0-.3-1.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.9.3h.1a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5h.1a1.7 1.7 0 0 0 1.9-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.9v.1a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1Z',
    ],
    users: [
        'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2',
        'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z',
        'M22 21v-2a4 4 0 0 0-3-3.9',
        'M16 3.1a4 4 0 0 1 0 7.8',
    ],
    x: ['M18 6 6 18', 'M6 6l12 12'],
};

const iconPaths = computed(() => paths[props.name]);
</script>

<template>
    <svg
        :class="props.class"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.8"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true"
    >
        <path v-for="(path, index) in iconPaths" :key="index" :d="path" />
    </svg>
</template>
