<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthLayout from '@/Layouts/AuthLayout.vue';

defineProps<{ hasWorkspaces: boolean }>();

const form = useForm({ name: '' });

function submit(): void {
    form.post('/workspaces');
}
</script>

<template>
    <Head title="Create workspace" />

    <AuthLayout title="Create a workspace" description="Workspaces isolate monitors, team members, alerts and billing.">
        <div v-if="hasWorkspaces" class="mb-5 rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-[12.5px] text-slate-600">
            You can switch between workspaces at any time from the sidebar.
        </div>

        <form class="space-y-4" @submit.prevent="submit">
            <div>
                <label for="name" class="pw-label">Workspace name</label>
                <input
                    id="name"
                    v-model="form.name"
                    type="text"
                    required
                    autofocus
                    class="pw-input"
                    :class="{ 'pw-input-error': form.errors.name }"
                    placeholder="Acme Cloud"
                />
                <p v-if="form.errors.name" class="pw-error">{{ form.errors.name }}</p>
                <p class="mt-1.5 text-[11.5px] text-slate-500">A URL-friendly slug is generated automatically.</p>
            </div>

            <button type="submit" class="pw-btn-primary w-full" :disabled="form.processing">
                {{ form.processing ? 'Creating…' : 'Create workspace' }}
            </button>
        </form>

        <p v-if="hasWorkspaces" class="mt-6 text-center text-[12.5px] text-slate-500">
            <Link href="/" class="font-medium text-brand-700 hover:text-brand-800">Back to dashboard</Link>
        </p>
    </AuthLayout>
</template>
