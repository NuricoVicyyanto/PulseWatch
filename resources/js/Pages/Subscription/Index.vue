<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import AppIcon from '@/Components/AppIcon.vue';
import PageHeader from '@/Components/PageHeader.vue';
import type { SharedData } from '@/types';
import { formatDate } from '@/lib/format';

interface PlanRow {
    id: string;
    name: string;
    max_monitors: number;
    min_interval_minutes: number;
    price_cents: number;
    price_label: string;
    features: string[];
}

const props = defineProps<{
    subscription: { plan_id: string; status: string; current_period_start: string | null; current_period_end: string | null } | null;
    plans: PlanRow[];
    usage: { monitors_used: number; monitors_limit: number; min_interval_minutes: number };
    invoices: Array<{ id: string; number: string; amount_cents: number; currency: string; status: string; paid_at: string | null }>;
    canManage: boolean;
}>();

const page = usePage<SharedData>();
const slug = computed(() => page.props.currentWorkspace?.slug ?? '');
const processing = ref<string | null>(null);

function changePlan(plan: PlanRow): void {
    if (plan.id === props.subscription?.plan_id) {
        return;
    }

    processing.value = plan.id;
    router.patch(`/workspaces/${slug.value}/subscription/plan`, { plan: plan.id }, {
        preserveScroll: true,
        onFinish: () => (processing.value = null),
    });
}

const usagePercent = computed(() => Math.min(100, Math.round((props.usage.monitors_used / Math.max(1, props.usage.monitors_limit)) * 100)));
</script>

<template>
    <Head title="Subscription" />

    <AppLayout>
        <PageHeader title="Subscription" description="Plan limits, usage and billing history for this workspace." />

        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            <section class="pw-card p-5 lg:col-span-2">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Current plan</p>
                        <h2 class="mt-1 text-[22px] font-semibold capitalize text-slate-900">
                            {{ plans.find((plan) => plan.id === subscription?.plan_id)?.name ?? 'Free' }}
                        </h2>
                        <p class="mt-1 text-[12.5px] text-slate-500">
                            {{ subscription?.status ?? 'active' }} · renews {{ formatDate(subscription?.current_period_end) }}
                        </p>
                    </div>
                    <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-medium capitalize text-emerald-700">{{ subscription?.status ?? 'active' }}</span>
                </div>

                <div class="mt-6">
                    <div class="flex items-center justify-between text-[12.5px]">
                        <span class="text-slate-600">Monitors used</span>
                        <span class="font-medium text-slate-900">{{ usage.monitors_used }} / {{ usage.monitors_limit }}</span>
                    </div>
                    <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full bg-brand-500 transition-all" :style="{ width: `${usagePercent}%` }" />
                    </div>
                    <p class="mt-2 text-[11.5px] text-slate-500">Minimum check interval on this plan: {{ usage.min_interval_minutes }} minute(s).</p>
                </div>
            </section>

            <section class="pw-card p-5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Billing mode</p>
                <h2 class="mt-1 text-[14px] font-semibold text-slate-900">Manual / no provider</h2>
                <p class="mt-2 text-[12px] leading-relaxed text-slate-500">
                    No payment provider is configured. Plan changes apply immediately and are recorded in the audit log. Plug a provider into the PaymentGateway interface before charging customers.
                </p>
            </section>
        </div>

        <section class="mt-6">
            <h2 class="text-[14px] font-semibold text-slate-900">Available plans</h2>
            <div class="mt-3 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <article
                    v-for="plan in plans"
                    :key="plan.id"
                    class="pw-card relative flex flex-col p-5"
                    :class="plan.id === subscription?.plan_id ? 'ring-2 ring-brand-500 ring-offset-2' : ''"
                >
                    <div class="flex items-center justify-between">
                        <h3 class="text-[14px] font-semibold text-slate-900">{{ plan.name }}</h3>
                        <span v-if="plan.id === subscription?.plan_id" class="rounded-full bg-brand-50 px-2 py-0.5 text-[10.5px] font-medium text-brand-700">Current</span>
                    </div>
                    <p class="mt-2 text-[22px] font-semibold text-slate-900">{{ plan.price_label }}</p>

                    <ul class="mt-4 flex-1 space-y-2">
                        <li class="flex items-start gap-2 text-[12px] text-slate-600">
                            <AppIcon name="check" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-emerald-600" />
                            {{ plan.max_monitors }} monitors
                        </li>
                        <li class="flex items-start gap-2 text-[12px] text-slate-600">
                            <AppIcon name="check" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-emerald-600" />
                            {{ plan.min_interval_minutes }}-minute interval
                        </li>
                        <li v-for="feature in plan.features" :key="feature" class="flex items-start gap-2 text-[12px] text-slate-600">
                            <AppIcon name="check" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-emerald-600" />
                            {{ feature }}
                        </li>
                    </ul>

                    <button
                        type="button"
                        class="mt-5 w-full"
                        :class="plan.id === subscription?.plan_id ? 'pw-btn-secondary' : 'pw-btn-primary'"
                        :disabled="!canManage || plan.id === subscription?.plan_id || processing !== null"
                        @click="changePlan(plan)"
                    >
                        {{ processing === plan.id ? 'Applying…' : plan.id === subscription?.plan_id ? 'Current plan' : `Switch to ${plan.name}` }}
                    </button>
                </article>
            </div>

            <p v-if="!canManage" class="mt-3 text-[12px] text-slate-500">Only the workspace owner can change the subscription.</p>
        </section>

        <section class="mt-6 pw-card overflow-hidden">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-[14px] font-semibold text-slate-900">Billing history</h2>
                <p class="mt-0.5 text-[12px] text-slate-500">Invoices are created by the payment provider integration.</p>
            </div>

            <div v-if="invoices.length" class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-slate-50/70">
                        <tr>
                            <th class="pw-th">Invoice</th>
                            <th class="pw-th">Amount</th>
                            <th class="pw-th">Status</th>
                            <th class="pw-th text-right">Paid</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="invoice in invoices" :key="invoice.id">
                            <td class="pw-td font-mono text-[12px]">{{ invoice.number }}</td>
                            <td class="pw-td">{{ (invoice.amount_cents / 100).toFixed(2) }} {{ invoice.currency }}</td>
                            <td class="pw-td capitalize">{{ invoice.status }}</td>
                            <td class="pw-td text-right text-[12px] text-slate-500">{{ formatDate(invoice.paid_at) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p v-else class="px-5 py-8 text-center text-[12.5px] text-slate-500">No invoices yet. Connect a payment provider to start billing.</p>
        </section>
    </AppLayout>
</template>
