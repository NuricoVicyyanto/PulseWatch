<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';

const props = defineProps<{
    page: { name: string; description: string | null; show_uptime: boolean; show_incidents: boolean };
    overallStatus: string;
    monitors: Array<{ id: string; name: string; status: string; uptime: number | null; last_checked_at: string | null }>;
    incidents: Array<{ id: string; monitor_name: string | null; status: string; started_at: string; resolved_at: string | null; duration: string }>;
    announcements: Array<{ id: string; title: string; body: string; type: string; starts_at: string | null; ends_at: string | null }>;
    updatedAt: string;
}>();
</script>

<template>
    <Head :title="page.name" />

    <PublicLayout
        :page-name="page.name"
        :description="page.description"
        :status="overallStatus"
        :show-uptime="page.show_uptime"
        :show-incidents="page.show_incidents"
        :monitors="monitors"
        :incidents="incidents"
        :announcements="announcements"
        :updated-at="updatedAt"
    />
</template>
