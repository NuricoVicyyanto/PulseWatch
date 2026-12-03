<script setup lang="ts">
import { ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import AppHeader from '@/Components/AppHeader.vue';
import AppSidebar from '@/Components/AppSidebar.vue';
import FlashMessages from '@/Components/FlashMessages.vue';

const sidebarOpen = ref(false);
const page = usePage();

watch(
    () => page.url,
    () => {
        sidebarOpen.value = false;
    },
);
</script>

<template>
    <div class="min-h-full">
        <app-sidebar :open="sidebarOpen" @close="sidebarOpen = false" />

        <div class="lg:pl-64">
            <app-header @toggle-sidebar="sidebarOpen = !sidebarOpen" />

            <main class="mx-auto w-full max-w-7xl px-4 py-7 sm:px-6 lg:px-8">
                <slot />
            </main>
        </div>

        <flash-messages />
    </div>
</template>
