<script setup lang="ts">
import { computed } from 'vue';

interface Point {
    date: string;
    value: number | null;
}

const props = withDefaults(
    defineProps<{
        data: Point[];
        color?: string;
        suffix?: string;
        min?: number | null;
        max?: number | null;
        height?: number;
    }>(),
    { color: '#059669', suffix: '', min: null, max: null, height: 220 },
);

const width = 640;
const padding = { left: 42, right: 14, top: 14, bottom: 26 };
const innerWidth = width - padding.left - padding.right;
const innerHeight = computed(() => props.height - padding.top - padding.bottom);

const values = computed(() => props.data.map((point) => point.value).filter((value): value is number => value !== null));

const bounds = computed(() => {
    if (values.value.length === 0) {
        return { min: 0, max: 1 };
    }

    let min = props.min ?? Math.min(...values.value);
    let max = props.max ?? Math.max(...values.value);

    if (min === max) {
        min = Math.max(0, min - 1);
        max = max + 1;
    }

    if (props.min === null && props.max === null) {
        const range = max - min;
        min = Math.max(0, min - range * 0.15);
        max = max + range * 0.15;
    }

    return { min, max };
});

const points = computed(() =>
    props.data.map((point, index) => {
        const x = padding.left + (props.data.length <= 1 ? innerWidth / 2 : (index / (props.data.length - 1)) * innerWidth);
        const ratio = point.value === null ? null : (point.value - bounds.value.min) / (bounds.value.max - bounds.value.min);
        const y = ratio === null ? null : padding.top + innerHeight.value - ratio * innerHeight.value;

        return { x, y, ...point };
    }),
);

const linePath = computed(() => {
    const segments: string[] = [];
    let started = false;

    for (const point of points.value) {
        if (point.y === null) {
            started = false;
            continue;
        }

        segments.push(`${started ? 'L' : 'M'}${point.x.toFixed(1)},${point.y.toFixed(1)}`);
        started = true;
    }

    return segments.join(' ');
});

const areaPath = computed(() => {
    const valid = points.value.filter((point) => point.y !== null);

    if (valid.length === 0) {
        return '';
    }

    const first = valid[0];
    const last = valid[valid.length - 1];
    const bottom = padding.top + innerHeight.value;

    return `${linePath.value} L${last.x.toFixed(1)},${bottom} L${first.x.toFixed(1)},${bottom} Z`;
});

const gridLines = computed(() => {
    const lines = [];

    for (let i = 0; i <= 4; i++) {
        const ratio = i / 4;
        const y = padding.top + ratio * innerHeight.value;
        const value = bounds.value.max - ratio * (bounds.value.max - bounds.value.min);
        lines.push({ y, value });
    }

    return lines;
});

const labels = computed(() => {
    if (props.data.length === 0) {
        return [];
    }

    const indexes = props.data.length > 2 ? [0, Math.floor((props.data.length - 1) / 2), props.data.length - 1] : [0, props.data.length - 1];

    return [...new Set(indexes)].map((index) => ({
        x: padding.left + (props.data.length <= 1 ? innerWidth / 2 : (index / (props.data.length - 1)) * innerWidth),
        label: new Date(`${props.data[index].date}T00:00:00`).toLocaleDateString('en', { month: 'short', day: 'numeric' }),
    }));
});

const gradientId = `chart-gradient-${Math.random().toString(36).slice(2, 8)}`;

function formatValue(value: number): string {
    return `${Math.round(value)}${props.suffix}`;
}

const hasData = computed(() => values.value.length > 0);
</script>

<template>
    <div>
        <div v-if="hasData" class="w-full overflow-hidden">
            <svg :viewBox="`0 0 ${width} ${height}`" class="h-auto w-full" role="img" aria-label="Time series chart">
                <defs>
                    <linearGradient :id="gradientId" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" :stop-color="color" stop-opacity="0.18" />
                        <stop offset="100%" :stop-color="color" stop-opacity="0" />
                    </linearGradient>
                </defs>

                <g v-for="line in gridLines" :key="line.y">
                    <line
                        :x1="padding.left"
                        :x2="width - padding.right"
                        :y1="line.y"
                        :y2="line.y"
                        stroke="#e2e8f0"
                        stroke-width="1"
                        :stroke-dasharray="line.value === bounds.min ? '0' : '3 4'"
                    />
                    <text :x="padding.left - 8" :y="line.y + 3.5" text-anchor="end" font-size="9.5" fill="#94a3b8">
                        {{ formatValue(line.value) }}
                    </text>
                </g>

                <path :d="areaPath" :fill="`url(#${gradientId})`" />
                <path :d="linePath" fill="none" :stroke="color" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />

                <template v-for="(point, index) in points" :key="index">
                    <circle v-if="point.y !== null" :cx="point.x" :cy="point.y" r="2.6" :fill="color" stroke="#fff" stroke-width="1.4">
                        <title>{{ point.date }}: {{ formatValue(point.value as number) }}</title>
                    </circle>
                </template>

                <text
                    v-for="label in labels"
                    :key="label.label"
                    :x="label.x"
                    :y="height - 7"
                    text-anchor="middle"
                    font-size="9.5"
                    fill="#94a3b8"
                >
                    {{ label.label }}
                </text>
            </svg>
        </div>

        <div v-else class="flex h-40 items-center justify-center rounded-lg border border-dashed border-slate-200 bg-slate-50">
            <p class="text-[12px] text-slate-500">Not enough data yet. Checks will populate this chart.</p>
        </div>
    </div>
</template>
