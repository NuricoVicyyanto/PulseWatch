<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import AuthLayout from '@/Layouts/AuthLayout.vue';
import AppIcon from '@/Components/AppIcon.vue';

defineProps<{ status?: string }>();

const form = useForm({});

function resend(): void {
    form.post('/email/verification-notification', {
        preserveScroll: true,
    });
}

function logout(): void {
    router.post('/logout');
}
</script>

<template>
    <Head title="Verify email" />

    <AuthLayout title="Verify your email" description="We sent a verification link to your inbox. Open it to activate your workspace access.">
        <div v-if="status" class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-[12.5px] text-emerald-700">
            {{ status }}
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="flex items-start gap-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-600">
                    <AppIcon name="mail" class="h-4.5 w-4.5" />
                </span>
                <div>
                    <p class="text-[13.5px] font-medium text-slate-900">Check your inbox</p>
                    <p class="mt-1 text-[12.5px] leading-relaxed text-slate-500">
                        The verification email may take a minute. In local development, mail is written to
                        <code class="rounded bg-slate-100 px-1 py-0.5 text-[11px]">storage/logs/laravel.log</code>.
                    </p>
                </div>
            </div>

            <button type="button" class="pw-btn-primary mt-5 w-full" :disabled="form.processing" @click="resend">
                {{ form.processing ? 'Sending…' : 'Resend verification email' }}
            </button>

            <button type="button" class="pw-btn-ghost mt-2 w-full" @click="logout">Sign out</button>
        </div>
    </AuthLayout>
</template>
