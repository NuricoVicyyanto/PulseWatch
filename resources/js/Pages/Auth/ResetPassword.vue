<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthLayout from '@/Layouts/AuthLayout.vue';

const props = defineProps<{ email: string; token: string }>();

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

function submit(): void {
    form.post('/reset-password', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <Head title="Choose a new password" />

    <AuthLayout title="Choose a new password" description="Use at least eight characters and avoid reused credentials.">
        <form class="space-y-4" @submit.prevent="submit">
            <div>
                <label for="email" class="pw-label">Email address</label>
                <input id="email" v-model="form.email" type="email" autocomplete="username" required class="pw-input" :class="{ 'pw-input-error': form.errors.email }" />
                <p v-if="form.errors.email" class="pw-error">{{ form.errors.email }}</p>
            </div>

            <div>
                <label for="password" class="pw-label">New password</label>
                <input id="password" v-model="form.password" type="password" autocomplete="new-password" required autofocus class="pw-input" :class="{ 'pw-input-error': form.errors.password }" />
                <p v-if="form.errors.password" class="pw-error">{{ form.errors.password }}</p>
            </div>

            <div>
                <label for="password_confirmation" class="pw-label">Confirm new password</label>
                <input id="password_confirmation" v-model="form.password_confirmation" type="password" autocomplete="new-password" required class="pw-input" />
            </div>

            <button type="submit" class="pw-btn-primary w-full" :disabled="form.processing">
                {{ form.processing ? 'Saving…' : 'Reset password' }}
            </button>
        </form>

        <p class="mt-6 text-center text-[12.5px] text-slate-500">
            <Link href="/login" class="font-medium text-brand-700 hover:text-brand-800">Back to sign in</Link>
        </p>
    </AuthLayout>
</template>
