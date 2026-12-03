<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import BrandLogo from '@/Components/BrandLogo.vue';
import FlashMessages from '@/Components/FlashMessages.vue';

defineProps<{
    title: string;
    description?: string;
}>();
</script>

<template>
    <div class="flex min-h-screen bg-slate-50">
        <aside class="hidden w-[42%] flex-col justify-between border-r border-slate-800 bg-slate-900 p-10 lg:flex">
            <Link href="/" class="flex items-center">
                <BrandLogo variant="dark" size="lg" />
            </Link>

            <div>
                <h2 class="max-w-sm text-[30px] font-semibold leading-tight tracking-tight text-white">
                    Know when your service goes down.
                </h2>
                <p class="mt-4 max-w-sm text-[13.5px] leading-relaxed text-slate-400">
                    Uptime, latency, incidents and status pages in one dashboard.
                </p>
            </div>
        </aside>

        <main class="flex flex-1 items-center justify-center px-4 py-10 sm:px-8">
            <div class="w-full max-w-md">
                <Link href="/" class="mb-8 flex items-center lg:hidden">
                    <BrandLogo size="lg" />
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
