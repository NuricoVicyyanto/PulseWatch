<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthLayout from '@/Layouts/AuthLayout.vue';

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

function submit(): void {
    form.post('/register', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <Head title="Create account" />

    <AuthLayout title="Create your account" description="Start monitoring in minutes. Your first workspace is free.">
        <form class="space-y-4" @submit.prevent="submit">
            <div>
                <label for="name" class="pw-label">Full name</label>
                <input id="name" v-model="form.name" type="text" autocomplete="name" required autofocus class="pw-input" :class="{ 'pw-input-error': form.errors.name }" placeholder="Ada Lovelace" />
                <p v-if="form.errors.name" class="pw-error">{{ form.errors.name }}</p>
            </div>

            <div>
                <label for="email" class="pw-label">Work email</label>
                <input id="email" v-model="form.email" type="email" autocomplete="username" required class="pw-input" :class="{ 'pw-input-error': form.errors.email }" placeholder="you@company.com" />
                <p v-if="form.errors.email" class="pw-error">{{ form.errors.email }}</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="password" class="pw-label">Password</label>
                    <input id="password" v-model="form.password" type="password" autocomplete="new-password" required class="pw-input" :class="{ 'pw-input-error': form.errors.password }" placeholder="8+ characters" />
                    <p v-if="form.errors.password" class="pw-error">{{ form.errors.password }}</p>
                </div>

                <div>
                    <label for="password_confirmation" class="pw-label">Confirm password</label>
                    <input id="password_confirmation" v-model="form.password_confirmation" type="password" autocomplete="new-password" required class="pw-input" placeholder="Repeat password" />
                </div>
            </div>

            <button type="submit" class="pw-btn-primary w-full" :disabled="form.processing">
                {{ form.processing ? 'Creating account…' : 'Create account' }}
            </button>

            <p class="text-center text-[11.5px] leading-relaxed text-slate-500">
                By creating an account you agree to responsible monitoring of infrastructure you are authorized to test.
            </p>
        </form>

        <p class="mt-6 text-center text-[12.5px] text-slate-500">
            Already have an account?
            <Link href="/login" class="font-medium text-brand-700 hover:text-brand-800">Sign in</Link>
        </p>
    </AuthLayout>
</template>
