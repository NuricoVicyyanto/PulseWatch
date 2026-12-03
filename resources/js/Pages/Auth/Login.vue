<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AuthLayout from '@/Layouts/AuthLayout.vue';
import type { SharedData } from '@/types';

defineProps<{ status?: string }>();

const page = usePage<SharedData>();
const showDemo = computed(() => ['local', 'development', 'testing'].includes(page.props.environment));

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

function submit(): void {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <Head title="Sign in" />

    <AuthLayout title="Sign in to PulseWatch" description="Monitor availability, incidents and response times from a single dashboard.">
        <div v-if="status" class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-[12.5px] text-emerald-700">
            {{ status }}
        </div>

        <form class="space-y-4" @submit.prevent="submit">
            <div>
                <label for="email" class="pw-label">Email address</label>
                <input id="email" v-model="form.email" type="email" autocomplete="username" required autofocus class="pw-input" :class="{ 'pw-input-error': form.errors.email }" placeholder="you@company.com" />
                <p v-if="form.errors.email" class="pw-error">{{ form.errors.email }}</p>
            </div>

            <div>
                <div class="flex items-center justify-between">
                    <label for="password" class="pw-label">Password</label>
                    <Link href="/forgot-password" class="mb-1.5 text-[12px] font-medium text-brand-700 hover:text-brand-800">Forgot password?</Link>
                </div>
                <input id="password" v-model="form.password" type="password" autocomplete="current-password" required class="pw-input" :class="{ 'pw-input-error': form.errors.password }" placeholder="••••••••" />
                <p v-if="form.errors.password" class="pw-error">{{ form.errors.password }}</p>
            </div>

            <label class="flex items-center gap-2 text-[12.5px] text-slate-600">
                <input v-model="form.remember" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" />
                Keep me signed in
            </label>

            <button type="submit" class="pw-btn-primary w-full" :disabled="form.processing">
                {{ form.processing ? 'Signing in…' : 'Sign in' }}
            </button>
        </form>

        <p class="mt-6 text-center text-[12.5px] text-slate-500">
            No account yet?
            <Link href="/register" class="font-medium text-brand-700 hover:text-brand-800">Create one</Link>
        </p>

        <div v-if="showDemo" class="mt-8 rounded-lg border border-slate-200 bg-slate-50 p-3.5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Demo workspace</p>
            <p class="mt-1.5 font-mono text-[12px] text-slate-600">demo@pulsewatch.test / password</p>
        </div>
    </AuthLayout>
</template>
