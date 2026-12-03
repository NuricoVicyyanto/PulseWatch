<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import AppIcon from '@/Components/AppIcon.vue';
import PageHeader from '@/Components/PageHeader.vue';
import { formatDate } from '@/lib/format';

defineProps<{
    stats: { users: number; workspaces: number; monitors: number; results: number; active_incidents: number };
    users: Array<{ id: string; name: string; email: string; is_admin: boolean; email_verified: boolean; memberships_count: number; created_at: string | null }>;
    workspaces: Array<{ id: string; name: string; slug: string; owner: string | null; monitors_count: number; members_count: number; created_at: string | null }>;
}>();

function toggleAdmin(id: string): void {
    router.patch(`/admin/users/${id}/admin`, {}, { preserveScroll: true });
}
</script>

<template>
    <Head title="Administration" />

    <AppLayout>
        <PageHeader title="System administration" description="Platform-wide usage and access controls." />

        <section class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
            <div v-for="item in [
                { label: 'Users', value: stats.users },
                { label: 'Workspaces', value: stats.workspaces },
                { label: 'Monitors', value: stats.monitors },
                { label: 'Check results', value: stats.results },
                { label: 'Active incidents', value: stats.active_incidents },
            ]" :key="item.label" class="pw-card p-4">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ item.label }}</p>
                <p class="mt-2 text-[24px] font-semibold leading-none text-slate-900">{{ item.value.toLocaleString() }}</p>
            </div>
        </section>

        <div class="mt-6 grid gap-6 xl:grid-cols-2">
            <section class="pw-card overflow-hidden">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-[14px] font-semibold text-slate-900">Recent users</h2>
                    <p class="mt-0.5 text-[12px] text-slate-500">Latest 50 accounts.</p>
                </div>

                <div class="max-h-[32rem] overflow-y-auto">
                    <table class="w-full">
                        <thead class="sticky top-0 bg-slate-50">
                            <tr>
                                <th class="pw-th">User</th>
                                <th class="pw-th">Admin</th>
                                <th class="pw-th text-right">Joined</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="user in users" :key="user.id" class="hover:bg-slate-50/60">
                                <td class="pw-td">
                                    <p class="font-medium text-slate-900">{{ user.name }}</p>
                                    <p class="text-[11.5px] text-slate-500">{{ user.email }} · {{ user.memberships_count }} workspace(s)</p>
                                </td>
                                <td class="pw-td">
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-[10.5px] font-medium"
                                        :class="user.is_admin ? 'bg-brand-50 text-brand-700' : 'bg-slate-100 text-slate-600'"
                                        @click="toggleAdmin(user.id)"
                                    >
                                        <AppIcon name="shield" class="h-3 w-3" />
                                        {{ user.is_admin ? 'Admin' : 'User' }}
                                    </button>
                                </td>
                                <td class="pw-td text-right text-[12px] text-slate-500">{{ formatDate(user.created_at) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="pw-card overflow-hidden">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-[14px] font-semibold text-slate-900">Workspaces</h2>
                    <p class="mt-0.5 text-[12px] text-slate-500">Latest 50 workspaces.</p>
                </div>

                <div class="max-h-[32rem] overflow-y-auto">
                    <table class="w-full">
                        <thead class="sticky top-0 bg-slate-50">
                            <tr>
                                <th class="pw-th">Workspace</th>
                                <th class="pw-th">Owner</th>
                                <th class="pw-th text-right">Monitors</th>
                                <th class="pw-th text-right">Members</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="workspace in workspaces" :key="workspace.id" class="hover:bg-slate-50/60">
                                <td class="pw-td">
                                    <p class="font-medium text-slate-900">{{ workspace.name }}</p>
                                    <p class="font-mono text-[11px] text-slate-500">/{{ workspace.slug }}</p>
                                </td>
                                <td class="pw-td">{{ workspace.owner ?? '—' }}</td>
                                <td class="pw-td text-right">{{ workspace.monitors_count }}</td>
                                <td class="pw-td text-right">{{ workspace.members_count }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
