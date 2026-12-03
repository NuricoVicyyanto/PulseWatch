<script setup lang="ts">
import { watch } from 'vue';
import AppIcon from '@/Components/AppIcon.vue';

const props = withDefaults(
    defineProps<{
        open: boolean;
        title: string;
        description?: string;
        width?: 'sm' | 'md' | 'lg';
    }>(),
    { width: 'md' },
);

const emit = defineEmits<{ 'update:open': [value: boolean] }>();

const widths = { sm: 'max-w-sm', md: 'max-w-lg', lg: 'max-w-2xl' };

watch(
    () => props.open,
    (open) => {
        document.body.style.overflow = open ? 'hidden' : '';
    },
);

function close(): void {
    emit('update:open', false);
}
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-150 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-100 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div v-if="open" class="fixed inset-0 z-[80] flex items-end justify-center bg-slate-900/40 p-4 sm:items-center" @click.self="close">
                <div class="w-full rounded-xl bg-white shadow-xl" :class="widths[width]">
                    <div class="flex items-start justify-between gap-4 border-b border-slate-200 px-5 py-4">
                        <div>
                            <h2 class="text-[15px] font-semibold text-slate-900">{{ title }}</h2>
                            <p v-if="description" class="mt-1 text-[12.5px] text-slate-500">{{ description }}</p>
                        </div>
                        <button type="button" class="rounded-md p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600" @click="close" aria-label="Close">
                            <AppIcon name="x" class="h-4.5 w-4.5" />
                        </button>
                    </div>

                    <div class="px-5 py-4">
                        <slot />
                    </div>

                    <div v-if="$slots.footer" class="flex items-center justify-end gap-2 border-t border-slate-200 px-5 py-3.5">
                        <slot name="footer" />
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
