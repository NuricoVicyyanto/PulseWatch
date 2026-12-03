<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import AppIcon from '@/Components/AppIcon.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import Modal from '@/Components/Modal.vue';
import PageHeader from '@/Components/PageHeader.vue';
import type { SharedData } from '@/types';
import { formatDate } from '@/lib/format';

interface MemberRow {
    membership_id: string;
    user_id: string;
    name: string;
    email: string;
    role: string;
    joined_at: string | null;
}

interface InvitationRow {
    id: string;
    email: string;
    role: string;
    expires_at: string;
}

const props = defineProps<{
    members: MemberRow[];
    invitations: InvitationRow[];
    ownerId: string;
    canManage: boolean;
    isOwner: boolean;
}>();

const page = usePage<SharedData>();
const slug = computed(() => page.props.currentWorkspace?.slug ?? '');
const inviteOpen = ref(false);
const inviteForm = useForm({ email: '', role: 'member' });
const updatingId = ref<string | null>(null);
const removeTarget = ref<MemberRow | null>(null);
const transferTarget = ref<MemberRow | null>(null);
const removing = ref(false);

const roleOptions = computed(() => {
    const role = page.props.currentWorkspace?.role;

    if (role === 'owner') {
        return ['admin', 'member', 'viewer'];
    }

    if (role === 'admin') {
        return ['member', 'viewer'];
    }

    return [];
});

function invite(): void {
    inviteForm.post(`/workspaces/${slug.value}/team/invitations`, {
        preserveScroll: true,
        onSuccess: () => {
            inviteForm.reset();
            inviteOpen.value = false;
        },
    });
}

function changeRole(member: MemberRow, role: string): void {
    updatingId.value = member.membership_id;
    router.patch(
        `/workspaces/${slug.value}/team/members/${member.membership_id}`,
        { role },
        { preserveScroll: true, onFinish: () => (updatingId.value = null) },
    );
}

function remove(): void {
    if (!removeTarget.value) {
        return;
    }

    removing.value = true;
    router.delete(`/workspaces/${slug.value}/team/members/${removeTarget.value.membership_id}`, {
        preserveScroll: true,
        onFinish: () => {
            removing.value = false;
            removeTarget.value = null;
        },
    });
}

function transfer(): void {
    if (!transferTarget.value) {
        return;
    }

    router.post(`/workspaces/${slug.value}/team/members/${transferTarget.value.membership_id}/transfer`, {}, {
        preserveScroll: true,
        onFinish: () => (transferTarget.value = null),
    });
}

function revoke(invitation: InvitationRow): void {
    router.delete(`/workspaces/${slug.value}/team/invitations/${invitation.id}`, { preserveScroll: true });
}
</script>

<template>
    <Head title="Team members" />

    <AppLayout>
        <PageHeader title="Team members" description="Manage workspace access and roles. Owners retain final control.">
            <template #actions>
                <button v-if="canManage" type="button" class="pw-btn-primary" @click="inviteOpen = true">
                    <AppIcon name="plus" class="h-4 w-4" />
                    Invite member
                </button>
            </template>
        </PageHeader>

        <section class="mt-6 pw-card overflow-hidden">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-[14px] font-semibold text-slate-900">Members</h2>
                <p class="mt-0.5 text-[12px] text-slate-500">{{ members.length }} people have access to this workspace.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-slate-50/70">
                        <tr>
                            <th class="pw-th">Member</th>
                            <th class="pw-th">Role</th>
                            <th class="pw-th">Joined</th>
                            <th class="pw-th text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="member in members" :key="member.membership_id" class="hover:bg-slate-50/60">
                            <td class="pw-td">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-slate-900 text-[11px] font-semibold uppercase text-white">
                                        {{ member.name.slice(0, 2) }}
                                    </span>
                                    <div>
                                        <p class="font-medium text-slate-900">
                                            {{ member.name }}
                                            <span v-if="member.user_id === ownerId" class="ml-1 rounded bg-brand-50 px-1.5 py-0.5 text-[10px] font-medium uppercase tracking-wide text-brand-700">Owner</span>
                                        </p>
                                        <p class="text-[11.5px] text-slate-500">{{ member.email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="pw-td">
                                <select
                                    v-if="canManage && member.user_id !== ownerId && roleOptions.length"
                                    :value="member.role"
                                    class="pw-select !w-32 !py-1.5 text-[12px]"
                                    :disabled="updatingId === member.membership_id"
                                    @change="changeRole(member, ($event.target as HTMLSelectElement).value)"
                                >
                                    <option v-for="role in roleOptions" :key="role" :value="role" class="capitalize">{{ role }}</option>
                                </select>
                                <span v-else class="text-[12.5px] font-medium capitalize text-slate-700">{{ member.role }}</span>
                            </td>
                            <td class="pw-td text-[12px] text-slate-500">{{ formatDate(member.joined_at) }}</td>
                            <td class="pw-td text-right">
                                <div v-if="canManage && member.user_id !== ownerId" class="flex items-center justify-end gap-1">
                                    <button
                                        v-if="isOwner"
                                        type="button"
                                        class="rounded-md px-2 py-1 text-[11.5px] font-medium text-slate-500 hover:bg-slate-100 hover:text-slate-700"
                                        @click="transferTarget = member"
                                    >
                                        Make owner
                                    </button>
                                    <button
                                        type="button"
                                        class="rounded-md p-1.5 text-slate-500 hover:bg-red-50 hover:text-red-600"
                                        title="Remove member"
                                        @click="removeTarget = member"
                                    >
                                        <AppIcon name="trash" class="h-4 w-4" />
                                    </button>
                                </div>
                                <span v-else class="text-[11.5px] text-slate-400">—</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section v-if="invitations.length" class="mt-6 pw-card overflow-hidden">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-[14px] font-semibold text-slate-900">Pending invitations</h2>
                <p class="mt-0.5 text-[12px] text-slate-500">Invitations expire after seven days.</p>
            </div>

            <ul class="divide-y divide-slate-100">
                <li v-for="invitation in invitations" :key="invitation.id" class="flex items-center justify-between gap-3 px-5 py-3.5">
                    <div>
                        <p class="text-[13px] font-medium text-slate-900">{{ invitation.email }}</p>
                        <p class="text-[11.5px] capitalize text-slate-500">{{ invitation.role }} · expires {{ formatDate(invitation.expires_at) }}</p>
                    </div>
                    <button v-if="canManage" type="button" class="pw-btn-ghost !px-2 !py-1 text-[12px] text-red-600 hover:bg-red-50" @click="revoke(invitation)">
                        Revoke
                    </button>
                </li>
            </ul>
        </section>

        <section class="mt-6 pw-card p-5">
          <h2 class="text-[14px] font-semibold text-slate-900">Role permissions</h2>
          <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div v-for="role in [
                { name: 'Owner', text: 'Full control, billing, deletion, ownership transfer.' },
                { name: 'Admin', text: 'Monitors, status pages, team management, notifications.' },
                { name: 'Member', text: 'Create and edit monitors, incidents, status pages.' },
                { name: 'Viewer', text: 'Read-only access to dashboards and history.' },
            ]" :key="role.name" class="rounded-lg border border-slate-200 bg-slate-50 p-3.5">
              <p class="text-[12.5px] font-semibold text-slate-900">{{ role.name }}</p>
              <p class="mt-1 text-[11.5px] leading-relaxed text-slate-500">{{ role.text }}</p>
            </div>
          </div>
        </section>

        <Modal v-model:open="inviteOpen" title="Invite a member" description="They will receive an email with a secure accept link." width="sm">
            <form class="space-y-4" @submit.prevent="invite">
                <div>
                    <label class="pw-label" for="invite-email">Email address</label>
                    <input id="invite-email" v-model="inviteForm.email" type="email" required class="pw-input" :class="{ 'pw-input-error': inviteForm.errors.email }" placeholder="teammate@company.com" />
                    <p v-if="inviteForm.errors.email" class="pw-error">{{ inviteForm.errors.email }}</p>
                </div>
                <div>
                    <label class="pw-label" for="invite-role">Role</label>
                    <select id="invite-role" v-model="inviteForm.role" class="pw-select">
                        <option v-for="role in roleOptions" :key="role" :value="role" class="capitalize">{{ role }}</option>
                    </select>
                    <p v-if="inviteForm.errors.role" class="pw-error">{{ inviteForm.errors.role }}</p>
                </div>
                <button type="submit" class="pw-btn-primary w-full" :disabled="inviteForm.processing">
                    {{ inviteForm.processing ? 'Sending…' : 'Send invitation' }}
                </button>
            </form>
        </Modal>

        <ConfirmDialog
            :open="removeTarget !== null"
            title="Remove member"
            :message="`Remove ${removeTarget?.name} from this workspace? They will lose access immediately.`"
            confirm-label="Remove member"
            :processing="removing"
            @update:open="removeTarget = null"
            @confirm="remove"
        />

        <ConfirmDialog
            :open="transferTarget !== null"
            title="Transfer ownership"
            :message="`Make ${transferTarget?.name} the workspace owner? You will become an admin and lose billing control.`"
            confirm-label="Transfer ownership"
            @update:open="transferTarget = null"
            @confirm="transfer"
        />
    </AppLayout>
</template>
