<script setup lang="ts">
import { computed } from 'vue';

type IconName =
    | 'activity'
    | 'alert'
    | 'arrow-left'
    | 'arrow-up-right'
    | 'bell'
    | 'building'
    | 'chart'
    | 'check'
    | 'chevron-down'
    | 'chevron-right'
    | 'clock'
    | 'copy'
    | 'credit-card'
    | 'edit'
    | 'external-link'
    | 'globe'
    | 'grid'
    | 'info'
    | 'lock'
    | 'mail'
    | 'menu'
    | 'monitor'
    | 'pause'
    | 'play'
    | 'plug'
    | 'plus'
    | 'refresh'
    | 'search'
    | 'send'
    | 'server'
    | 'settings'
    | 'shield'
    | 'trash'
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
    'arrow-left': ['M19 12H5', 'm12 19-7-7 7-7'],
    'arrow-up-right': ['M7 17 17 7', 'M7 7h10v10'],
    bell: ['M18 8a6 6 0 1 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9', 'M10.3 21a2 2 0 0 0 3.4 0'],
    building: ['M3 21h18', 'M5 21V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16', 'M9 7h1', 'M14 7h1', 'M9 11h1', 'M14 11h1', 'M9 15h1', 'M14 15h1'],
    chart: ['M3 3v18h18', 'M7 15l4-5 3 3 5-7'],
    check: ['M20 6 9 17l-5-5'],
    'chevron-down': ['m6 9 6 6 6-6'],
    'chevron-right': ['m9 18 6-6-6-6'],
    clock: ['M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20Z', 'M12 6v6l4 2'],
    copy: ['M8 8h12v12H8z', 'M4 16V4h12'],
    'credit-card': ['M2 7h20v12H2z', 'M2 11h20'],
    edit: ['M12 20h9', 'M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z'],
    'external-link': ['M15 3h6v6', 'M10 14 21 3', 'M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6'],
    globe: ['M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20Z', 'M2 12h20', 'M12 2a15 15 0 0 1 0 20 15 15 0 0 1 0-20Z'],
    grid: ['M3 3h7v7H3z', 'M14 3h7v7h-7z', 'M14 14h7v7h-7z', 'M3 14h7v7H3z'],
    info: ['M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20Z', 'M12 16v-4', 'M12 8h.01'],
    lock: ['M5 11h14v10H5z', 'M8 11V7a4 4 0 0 1 8 0v4'],
    mail: ['M2 5h20v14H2z', 'm2 6 10 7 10-7'],
    menu: ['M4 6h16', 'M4 12h16', 'M4 18h16'],
    monitor: ['M3 4h18v12H3z', 'M8 20h8', 'M12 16v4'],
    pause: ['M8 4h3v16H8z', 'M13 4h3v16h-3z'],
    play: ['m7 4 13 8-13 8Z'],
    plug: ['M9 2v6', 'M15 2v6', 'M6 8h12v4a6 6 0 0 1-12 0z', 'M12 18v4'],
    plus: ['M12 5v14', 'M5 12h14'],
    refresh: ['M21 12a9 9 0 1 1-3-6.7', 'M21 3v6h-6'],
    search: ['M11 19a8 8 0 1 0 0-16 8 8 0 0 0 0 16Z', 'm21 21-4.3-4.3'],
    send: ['m22 2-7 20-4-9-9-4Z', 'M22 2 11 13'],
    server: ['M3 4h18v6H3z', 'M3 14h18v6H3z', 'M7 7h.01', 'M7 17h.01'],
    settings: [
        'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z',
        'M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1-1.6 1.7 1.7 0 0 0-1.9.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.9 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.6-1 1.7 1.7 0 0 0-.3-1.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.9.3h.1a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5h.1a1.7 1.7 0 0 0 1.9-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.9v.1a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1Z',
    ],
    shield: ['M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z', 'm9 12 2 2 4-4'],
    trash: ['M3 6h18', 'M8 6V4h8v2', 'M19 6l-1 14H6L5 6', 'M10 11v6', 'M14 11v6'],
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
