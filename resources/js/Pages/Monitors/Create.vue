<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import AppIcon from '@/Components/AppIcon.vue';
import MonitorForm from '@/Components/MonitorForm.vue';
import PageHeader from '@/Components/PageHeader.vue';
import type { SharedData } from '@/types';

defineProps<{
    minInterval: number;
    monitorLimit: number;
    monitorsUsed: number;
    agents: Array<{ id: string; name: string; is_online: boolean }>;
}>();

const page = usePage<SharedData>();
const slug = computed(() => page.props.currentWorkspace?.slug ?? '');
</script>

<template>
    <Head title="New monitor" />

    <AppLayout>
        <div class="mb-5">
            <Link :href="`/workspaces/${slug}/monitors`" class="inline-flex items-center gap-1.5 text-[12.5px] font-medium text-slate-500 hover:text-slate-800">
                <AppIcon name="arrow-left" class="h-3.5 w-3.5" />
                Back to monitors
            </Link>
        </div>

        <PageHeader
            title="New monitor"
            :description="`Configure the check. ${monitorsUsed} of ${monitorLimit} monitors used.`"
        />

        <div class="mt-6 max-w-4xl">
            <MonitorForm
                :min-interval="minInterval"
                :submit-url="`/workspaces/${slug}/monitors`"
                :cancel-url="`/workspaces/${slug}/monitors`"
                :agents="agents"
                method="post"
            />
        </div>
    </AppLayout>
</template>
