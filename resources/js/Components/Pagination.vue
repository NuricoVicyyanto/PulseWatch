<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { Paginator } from '@/types';

defineProps<{
    paginator: Paginator<unknown>;
}>();
</script>

<template>
    <div
        v-if="paginator.total > 0"
        class="flex flex-col items-center justify-between gap-3 border-t border-slate-200 px-4 py-3 sm:flex-row"
    >
        <p class="text-[12px] text-slate-500">
            Showing <span class="font-medium text-slate-700">{{ paginator.from }}</span>
            to <span class="font-medium text-slate-700">{{ paginator.to }}</span>
            of <span class="font-medium text-slate-700">{{ paginator.total }}</span>
        </p>

        <nav v-if="paginator.last_page > 1" class="flex items-center gap-1" aria-label="Pagination">
            <template v-for="(link, index) in paginator.links" :key="index">
                <Link
                    v-if="link.url"
                    :href="link.url"
                    preserve-scroll
                    class="flex h-8 min-w-8 items-center justify-center rounded-md border px-2 text-[12px] font-medium transition-colors"
                    :class="
                        link.active
                            ? 'border-brand-600 bg-brand-600 text-white'
                            : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'
                    "
                    v-html="link.label"
                />
                <span
                    v-else
                    class="flex h-8 min-w-8 items-center justify-center rounded-md border border-slate-100 px-2 text-[12px] text-slate-300"
                    v-html="link.label"
                />
            </template>
        </nav>
    </div>
</template>
