<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AppIcon from '@/Components/AppIcon.vue';
import FlashMessages from '@/Components/FlashMessages.vue';

defineProps<{
    title: string;
    description?: string;
}>();
</script>

<template>
    <div class="flex min-h-screen bg-slate-50">
        <aside class="relative hidden w-[44%] overflow-hidden bg-slate-950 p-10 lg:flex lg:flex-col">
            <div class="absolute -left-24 -top-24 h-72 w-72 rounded-full bg-brand-500/20 blur-3xl" />
            <div class="absolute -bottom-32 -right-24 h-96 w-96 rounded-full bg-brand-600/10 blur-3xl" />

            <Link href="/" class="relative flex items-center gap-2.5">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-500 text-white">
                    <AppIcon name="activity" class="h-5 w-5" />
                </span>
                <span class="text-[16px] font-semibold tracking-tight text-white">PulseWatch</span>
            </Link>

            <div class="relative mt-auto">
                <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-brand-300">Reliability, simplified</p>
                <h2 class="mt-4 max-w-md text-[32px] font-semibold leading-[1.15] tracking-tight text-white">
                    Know the moment your service stops working.
                </h2>
                <p class="mt-4 max-w-sm text-[13.5px] leading-relaxed text-slate-400">
                    Uptime, response time, incidents, SSL expiry and public status pages — one dashboard for every website and API you run.
                </p>

                <div class="mt-8 grid max-w-sm grid-cols-2 gap-3">
                    <div class="rounded-xl border border-white/10 bg-white/5 p-3.5">
                        <p class="text-[11px] text-slate-400">Minimum interval</p>
                        <p class="mt-1 text-[18px] font-semibold text-white">60s</p>
                    </div>
                    <div class="rounded-xl border border-white/10 bg-white/5 p-3.5">
                        <p class="text-[11px] text-slate-400">Checks per monitor</p>
                        <p class="mt-1 text-[18px] font-semibold text-white">24/7</p>
                    </div>
                </div>
            </div>

            <p class="relative mt-10 text-[11.5px] text-slate-500">Native Laravel, PostgreSQL and Redis. No containers required.</p>
        </aside>

        <main class="flex flex-1 items-center justify-center px-4 py-10 sm:px-8">
            <div class="w-full max-w-md">
                <Link href="/" class="mb-8 flex items-center gap-2.5 lg:hidden">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-600 text-white">
                        <AppIcon name="activity" class="h-5 w-5" />
                    </span>
                    <span class="text-[16px] font-semibold text-slate-900">PulseWatch</span>
                </Link>

                <h1 class="text-[24px] font-semibold tracking-tight text-slate-900">{{ title }}</h1>
                <p v-if="description" class="mt-1.5 text-[13.5px] leading-relaxed text-slate-500">{{ description }}</p>

                <div class="mt-7">
                    <slot />
                </div>
            </div>
        </main>

        <flash-messages />
    </div>
</template>
