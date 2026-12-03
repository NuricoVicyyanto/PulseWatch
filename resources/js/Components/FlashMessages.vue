<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import AppIcon from '@/Components/AppIcon.vue';
import type { SharedData } from '@/types';

const page = usePage<SharedData>();
const visible = ref(false);
const message = ref('');
const tone = ref<'success' | 'error'>('success');

const flash = computed(() => page.props.flash);

watch(
    flash,
    (value) => {
        const next = value?.error ?? value?.success;

        if (!next) {
            return;
        }

        message.value = next;
        tone.value = value?.error ? 'error' : 'success';
        visible.value = true;

        window.setTimeout(() => {
            visible.value = false;
        }, 5000);
    },
    { immediate: true, deep: true },
);
</script>

<template>
    <Transition
        enter-active-class="transition duration-200 ease-out"
        enter-from-class="translate-y-2 opacity-0"
        enter-to-class="translate-y-0 opacity-100"
        leave-active-class="transition duration-150 ease-in"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
    >
        <div
            v-if="visible"
            class="fixed right-4 top-4 z-[100] flex w-[min(24rem,calc(100vw-2rem))] items-start gap-3 rounded-xl border bg-white p-4 shadow-lg"
            :class="tone === 'success' ? 'border-emerald-200' : 'border-red-200'"
            role="status"
        >
            <span
                class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full"
                :class="tone === 'success' ? 'bg-emerald-50 text-emerald-600' : 'bg-red-50 text-red-600'"
            >
                <AppIcon :name="tone === 'success' ? 'check' : 'alert'" class="h-4 w-4" />
            </span>
            <p class="flex-1 text-[13px] leading-relaxed text-slate-700">{{ message }}</p>
            <button type="button" class="text-slate-400 hover:text-slate-600" @click="visible = false" aria-label="Dismiss">
                <AppIcon name="x" class="h-4 w-4" />
            </button>
        </div>
    </Transition>
</template>
