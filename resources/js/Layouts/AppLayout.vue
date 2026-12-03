<script setup lang="ts">
import { ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import AppHeader from '@/Components/AppHeader.vue';
import AppSidebar from '@/Components/AppSidebar.vue';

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
        <AppSidebar :open="sidebarOpen" @close="sidebarOpen = false" />

        <div class="lg:pl-64">
            <AppHeader @toggle-sidebar="sidebarOpen = !sidebarOpen" />

            <main class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
                <slot />
            </main>
        </div>
    </div>
</template>
