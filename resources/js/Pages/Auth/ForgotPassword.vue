<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthLayout from '@/Layouts/AuthLayout.vue';

defineProps<{ status?: string }>();

const form = useForm({ email: '' });

function submit(): void {
    form.post('/forgot-password');
}
</script>

<template>
    <Head title="Reset password" />

    <AuthLayout title="Reset your password" description="We will email you a secure link to choose a new password.">
        <div v-if="status" class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-[12.5px] text-emerald-700">
            {{ status }}
        </div>

        <form class="space-y-4" @submit.prevent="submit">
            <div>
                <label for="email" class="pw-label">Email address</label>
                <input id="email" v-model="form.email" type="email" autocomplete="username" required autofocus class="pw-input" :class="{ 'pw-input-error': form.errors.email }" placeholder="you@company.com" />
                <p v-if="form.errors.email" class="pw-error">{{ form.errors.email }}</p>
            </div>

            <button type="submit" class="pw-btn-primary w-full" :disabled="form.processing">
                {{ form.processing ? 'Sending…' : 'Email reset link' }}
            </button>
        </form>

        <p class="mt-6 text-center text-[12.5px] text-slate-500">
            <Link href="/login" class="font-medium text-brand-700 hover:text-brand-800">Back to sign in</Link>
        </p>
    </AuthLayout>
</template>
