<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import AppIcon from '@/Components/AppIcon.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import PageHeader from '@/Components/PageHeader.vue';
import type { SharedData } from '@/types';
import { formatDate } from '@/lib/format';

interface AdminUser {
    id: string;
    name: string;
    email: string;
    is_admin: boolean;
    is_suspended: boolean;
    email_verified: boolean;
    memberships_count: number;
    created_at: string | null;
}

interface AdminWorkspace {
    id: string;
    name: string;
    slug: string;
    owner: string | null;
    monitors_count: number;
    members_count: number;
    created_at: string | null;
}

const props = defineProps<{
    stats: { users: number; workspaces: number; monitors: number; results: number; active_incidents: number };
    users: AdminUser[];
    workspaces: AdminWorkspace[];
    search: string;
}>();

const page = usePage<SharedData>();
const query = ref(props.search);
const confirmUser = ref<AdminUser | null>(null);
const confirmWorkspace = ref<AdminWorkspace | null>(null);
const working = ref(false);

function submitSearch(): void {
    router.get('/admin', query.value ? { search: query.value } : {}, {
        preserveState: true,
        replace: true,
    });
}

function toggleAdmin(user: AdminUser): void {
    router.patch(`/admin/users/${user.id}/admin`, {}, { preserveScroll: true });
}

function toggleSuspension(user: AdminUser): void {
    router.patch(`/admin/users/${user.id}/suspend`, {}, { preserveScroll: true });
}

function resetPassword(user: AdminUser): void {
    router.post(`/admin/users/${user.id}/reset-password`, {}, { preserveScroll: true });
}

function deleteUser(): void {
    if (!confirmUser.value) {
        return;
    }

    working.value = true;
    router.delete(`/admin/users/${confirmUser.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            working.value = false;
            confirmUser.value = null;
        },
    });
}

function deleteWorkspace(): void {
    if (!confirmWorkspace.value) {
        return;
    }

    working.value = true;
    router.delete(`/admin/workspaces/${confirmWorkspace.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            working.value = false;
            confirmWorkspace.value = null;
        },
    });
}
</script>

<template>
    <Head title="Administration" />

    <AppLayout>
        <PageHeader title="System administration" description="Users, workspaces and platform access." />

        <section class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
            <div v-for="item in [
                { label: 'Users', value: stats.users },
                { label: 'Workspaces', value: stats.workspaces },
                { label: 'Monitors', value: stats.monitors },
                { label: 'Check results', value: stats.results },
                { label: 'Active incidents', value: stats.active_incidents },
            ]" :key="item.label" class="pw-card p-4">
                <p class="text-[12px] font-medium text-slate-500">{{ item.label }}</p>
                <p class="mt-2 text-[24px] font-semibold leading-none text-slate-900">{{ item.value.toLocaleString() }}</p>
            </div>
        </section>

        <section class="mt-6 pw-card overflow-hidden">
            <div class="flex flex-col gap-3 border-b border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-[14px] font-semibold text-slate-900">Users</h2>
                    <p class="mt-0.5 text-[12px] text-slate-500">Latest 100 accounts.</p>
                </div>

                <form class="relative w-full sm:w-72" @submit.prevent="submitSearch">
                    <AppIcon name="search" class="pointer-events-none absolute left-2.5 top-2.5 h-4 w-4 text-slate-400" />
                    <input v-model="query" type="search" class="pw-input pl-8" placeholder="Search name or email…" />
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-slate-50/70">
                        <tr>
                            <th class="pw-th">User</th>
                            <th class="pw-th">Access</th>
                            <th class="pw-th">Workspaces</th>
                            <th class="pw-th">Joined</th>
                            <th class="pw-th text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="user in users" :key="user.id" class="hover:bg-slate-50/60">
                            <td class="pw-td">
                                <p class="font-medium text-slate-900">{{ user.name }}</p>
                                <p class="text-[11.5px] text-slate-500">{{ user.email }}</p>
                            </td>
                            <td class="pw-td">
                                <span class="text-[11px] font-medium" :class="user.is_admin ? 'text-brand-700' : 'text-slate-500'">
                                    {{ user.is_admin ? 'Superadmin' : 'User' }}
                                </span>
                                <span v-if="user.is_suspended" class="ml-2 text-[11px] font-medium text-red-700">Suspended</span>
                            </td>
                            <td class="pw-td">{{ user.memberships_count }}</td>
                            <td class="pw-td text-[12px] text-slate-500">{{ formatDate(user.created_at) }}</td>
                            <td class="pw-td">
                                <div v-if="user.id !== page.props.auth.user?.id" class="flex flex-wrap items-center justify-end gap-1">
                                    <button type="button" class="pw-btn-ghost !px-2 !py-1 text-[11.5px]" @click="toggleAdmin(user)">
                                        {{ user.is_admin ? 'Remove admin' : 'Make admin' }}
                                    </button>
                                    <button type="button" class="pw-btn-ghost !px-2 !py-1 text-[11.5px]" @click="toggleSuspension(user)">
                                        {{ user.is_suspended ? 'Activate' : 'Suspend' }}
                                    </button>
                                    <button type="button" class="pw-btn-ghost !px-2 !py-1 text-[11.5px]" @click="resetPassword(user)">
                                        Reset password
                                    </button>
                                    <button type="button" class="rounded p-1.5 text-slate-400 hover:bg-red-50 hover:text-red-600" aria-label="Delete user" @click="confirmUser = user">
                                        <AppIcon name="trash" class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                                <span v-else class="block text-right text-[11px] text-slate-400">Current account</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="mt-6 pw-card overflow-hidden">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-[14px] font-semibold text-slate-900">Workspaces</h2>
                <p class="mt-0.5 text-[12px] text-slate-500">Open any workspace as superadmin.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-slate-50/70">
                        <tr>
                            <th class="pw-th">Workspace</th>
                            <th class="pw-th">Owner</th>
                            <th class="pw-th">Monitors</th>
                            <th class="pw-th">Members</th>
                            <th class="pw-th text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="workspace in workspaces" :key="workspace.id" class="hover:bg-slate-50/60">
                            <td class="pw-td">
                                <p class="font-medium text-slate-900">{{ workspace.name }}</p>
                                <p class="font-mono text-[11px] text-slate-500">/{{ workspace.slug }}</p>
                            </td>
                            <td class="pw-td">{{ workspace.owner ?? '-' }}</td>
                            <td class="pw-td">{{ workspace.monitors_count }}</td>
                            <td class="pw-td">{{ workspace.members_count }}</td>
                            <td class="pw-td">
                                <div class="flex items-center justify-end gap-1">
                                    <Link :href="`/workspaces/${workspace.slug}`" class="pw-btn-secondary !px-2.5 !py-1 text-[11.5px]">
                                        Open
                                    </Link>
                                    <button type="button" class="rounded p-1.5 text-slate-400 hover:bg-red-50 hover:text-red-600" aria-label="Delete workspace" @click="confirmWorkspace = workspace">
                                        <AppIcon name="trash" class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <ConfirmDialog
            :open="confirmUser !== null"
            title="Delete user"
            :message="`Delete ${confirmUser?.name}? Their memberships and sessions will be removed. Workspaces they own must be transferred first.`"
            confirm-label="Delete user"
            :processing="working"
            @update:open="confirmUser = null"
            @confirm="deleteUser"
        />

        <ConfirmDialog
            :open="confirmWorkspace !== null"
            title="Delete workspace"
            :message="`Delete ${confirmWorkspace?.name}? Monitors, results, incidents and status pages will be removed.`"
            confirm-label="Delete workspace"
            :processing="working"
            @update:open="confirmWorkspace = null"
            @confirm="deleteWorkspace"
        />
    </AppLayout>
</template>
