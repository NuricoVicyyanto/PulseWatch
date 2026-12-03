<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import AppIcon from '@/Components/AppIcon.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import PageHeader from '@/Components/PageHeader.vue';
import type { SharedData } from '@/types';
import { formatDate } from '@/lib/format';

const props = defineProps<{
    workspace: { id: string; name: string; slug: string; created_at: string | null; plan: string; monitors_used: number; monitors_limit: number };
    profile: { name: string; email: string; email_verified: boolean };
    role: string | null;
    canManage: boolean;
    canAudit: boolean;
}>();

const page = usePage<SharedData>();
const slug = computed(() => page.props.currentWorkspace?.slug ?? '');
const tab = ref<'workspace' | 'profile' | 'security'>('workspace');
const confirmDelete = ref(false);
const deleting = ref(false);

const workspaceForm = useForm({ name: props.workspace.name });
const profileForm = useForm({ name: props.profile.name, email: props.profile.email });
const passwordForm = useForm({ current_password: '', password: '', password_confirmation: '' });

function saveWorkspace(): void {
    workspaceForm.patch(`/workspaces/${slug.value}/settings/workspace`, { preserveScroll: true });
}

function saveProfile(): void {
    profileForm.patch(`/workspaces/${slug.value}/settings/profile`, { preserveScroll: true });
}

function savePassword(): void {
    passwordForm.put(`/workspaces/${slug.value}/settings/password`, {
        preserveScroll: true,
        onSuccess: () => passwordForm.reset(),
    });
}

function deleteWorkspace(): void {
    deleting.value = true;
    router.delete(`/workspaces/${slug.value}/settings/workspace`, {
        onFinish: () => {
            deleting.value = false;
            confirmDelete.value = false;
        },
    });
}

const tabs = [
    { key: 'workspace', label: 'Workspace' },
    { key: 'profile', label: 'Profile' },
    { key: 'security', label: 'Security' },
] as const;
</script>

<template>
    <Head title="Settings" />

    <AppLayout>
        <PageHeader title="Settings" description="Workspace configuration, your profile and account security.">
            <template #actions>
                <Link v-if="canAudit" :href="`/workspaces/${slug}/audit-logs`" class="pw-btn-secondary">
                    <AppIcon name="shield" class="h-4 w-4" />
                    Audit logs
                </Link>
            </template>
        </PageHeader>

        <div class="mt-6 grid gap-6 lg:grid-cols-4">
            <nav class="lg:col-span-1">
                <div class="pw-card p-1.5">
                    <button
                        v-for="item in tabs"
                        :key="item.key"
                        type="button"
                        class="flex w-full items-center gap-2 rounded-md px-3 py-2 text-left text-[12.5px] font-medium transition-colors"
                        :class="tab === item.key ? 'bg-slate-100 text-slate-900' : 'text-slate-600 hover:bg-slate-50'"
                        @click="tab = item.key"
                    >
                        <AppIcon :name="item.key === 'workspace' ? 'building' : item.key === 'profile' ? 'users' : 'lock'" class="h-4 w-4 text-slate-400" />
                        {{ item.label }}
                    </button>
                </div>

                <div class="mt-3 rounded-lg border border-slate-200 bg-white p-3.5">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Workspace</p>
                    <p class="mt-1.5 truncate text-[12.5px] font-medium text-slate-900">{{ workspace.name }}</p>
                    <p class="text-[11.5px] capitalize text-slate-500">{{ role }} · {{ workspace.plan }}</p>
                    <p class="mt-2 text-[11px] text-slate-500">{{ workspace.monitors_used }} / {{ workspace.monitors_limit }} monitors</p>
                </div>
            </nav>

            <div class="space-y-6 lg:col-span-3">
                <template v-if="tab === 'workspace'">
                    <section class="pw-card p-5">
                        <h2 class="text-[14px] font-semibold text-slate-900">Workspace details</h2>
                        <p class="mt-0.5 text-[12px] text-slate-500">Applies to all members.</p>

                        <form class="mt-5 max-w-lg space-y-4" @submit.prevent="saveWorkspace">
                            <div>
                                <label class="pw-label" for="workspace-name">Workspace name</label>
                                <input id="workspace-name" v-model="workspaceForm.name" type="text" required class="pw-input" :class="{ 'pw-input-error': workspaceForm.errors.name }" :disabled="!canManage" />
                                <p v-if="workspaceForm.errors.name" class="pw-error">{{ workspaceForm.errors.name }}</p>
                            </div>

                            <div>
                                <label class="pw-label">Workspace slug</label>
                                <input :value="workspace.slug" type="text" class="pw-input bg-slate-50 font-mono text-[12px]" disabled />
                                <p class="mt-1.5 text-[11.5px] text-slate-500">Slugs are immutable to keep links and status pages stable.</p>
                            </div>

                            <div class="flex items-center justify-between text-[12px] text-slate-500">
                                <span>Created {{ formatDate(workspace.created_at) }}</span>
                                <button v-if="canManage" type="submit" class="pw-btn-primary" :disabled="workspaceForm.processing">
                                    {{ workspaceForm.processing ? 'Saving…' : 'Save workspace' }}
                                </button>
                            </div>
                        </form>
                    </section>

                    <section v-if="canManage" class="pw-card border-red-200 p-5">
                        <h2 class="text-[14px] font-semibold text-red-700">Danger zone</h2>
                        <p class="mt-1 max-w-xl text-[12.5px] leading-relaxed text-slate-500">
                            Deleting this workspace permanently removes monitors, results, incidents, status pages and subscriptions. This action cannot be undone.
                        </p>
                        <button type="button" class="pw-btn-danger mt-4" @click="confirmDelete = true">
                            <AppIcon name="trash" class="h-4 w-4" />
                            Delete workspace
                        </button>
                    </section>
                </template>

                <template v-else-if="tab === 'profile'">
                    <section class="pw-card p-5">
                        <h2 class="text-[14px] font-semibold text-slate-900">Your profile</h2>
                        <p class="mt-0.5 text-[12px] text-slate-500">Used for notifications and team listings.</p>

                        <form class="mt-5 max-w-lg space-y-4" @submit.prevent="saveProfile">
                            <div>
                                <label class="pw-label" for="profile-name">Full name</label>
                                <input id="profile-name" v-model="profileForm.name" type="text" required class="pw-input" :class="{ 'pw-input-error': profileForm.errors.name }" />
                                <p v-if="profileForm.errors.name" class="pw-error">{{ profileForm.errors.name }}</p>
                            </div>

                            <div>
                                <label class="pw-label" for="profile-email">Email address</label>
                                <input id="profile-email" v-model="profileForm.email" type="email" required class="pw-input" :class="{ 'pw-input-error': profileForm.errors.email }" />
                                <p v-if="profileForm.errors.email" class="pw-error">{{ profileForm.errors.email }}</p>
                                <p v-if="profile.email_verified" class="mt-1.5 flex items-center gap-1.5 text-[11.5px] text-emerald-600">
                                    <AppIcon name="check" class="h-3.5 w-3.5" />
                                    Verified
                                </p>
                                <p v-else class="mt-1.5 text-[11.5px] text-amber-600">Not verified. Check your inbox for the verification link.</p>
                            </div>

                            <button type="submit" class="pw-btn-primary" :disabled="profileForm.processing">
                                {{ profileForm.processing ? 'Saving…' : 'Save profile' }}
                            </button>
                        </form>
                    </section>
                </template>

                <template v-else>
                    <section class="pw-card p-5">
                        <h2 class="text-[14px] font-semibold text-slate-900">Change password</h2>
                        <p class="mt-0.5 text-[12px] text-slate-500">Sessions stay valid until they expire.</p>

                        <form class="mt-5 max-w-lg space-y-4" @submit.prevent="savePassword">
                            <div>
                                <label class="pw-label" for="current-password">Current password</label>
                                <input id="current-password" v-model="passwordForm.current_password" type="password" required autocomplete="current-password" class="pw-input" :class="{ 'pw-input-error': passwordForm.errors.current_password }" />
                                <p v-if="passwordForm.errors.current_password" class="pw-error">{{ passwordForm.errors.current_password }}</p>
                            </div>

                            <div>
                                <label class="pw-label" for="new-password">New password</label>
                                <input id="new-password" v-model="passwordForm.password" type="password" required autocomplete="new-password" class="pw-input" :class="{ 'pw-input-error': passwordForm.errors.password }" />
                                <p v-if="passwordForm.errors.password" class="pw-error">{{ passwordForm.errors.password }}</p>
                            </div>

                            <div>
                                <label class="pw-label" for="confirm-password">Confirm new password</label>
                                <input id="confirm-password" v-model="passwordForm.password_confirmation" type="password" required autocomplete="new-password" class="pw-input" />
                            </div>

                            <button type="submit" class="pw-btn-primary" :disabled="passwordForm.processing">
                                {{ passwordForm.processing ? 'Updating…' : 'Update password' }}
                            </button>
                        </form>
                    </section>
                </template>
            </div>
        </div>

        <ConfirmDialog
            :open="confirmDelete"
            title="Delete workspace"
            :message="`Permanently delete “${workspace.name}” and all of its monitoring data?`"
            confirm-label="Delete workspace"
            :processing="deleting"
            @update:open="confirmDelete = $event"
            @confirm="deleteWorkspace"
        />
    </AppLayout>
</template>
