<?php

namespace App\Http\Controllers\Workspaces;

use App\Http\Controllers\Controller;
use App\Http\Requests\Workspaces\ChangePlanRequest;
use App\Models\Plan;
use App\Models\SubscriptionInvoice;
use App\Models\Workspace;
use App\Services\Billing\PlanLimitService;
use App\Services\Billing\SubscriptionService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SubscriptionController extends Controller
{
    public function index(Workspace $workspace, PlanLimitService $limits): Response
    {
        $this->authorize('view', $workspace);

        $summary = $limits->summary($workspace);
        $subscription = $workspace->subscription;

        $plans = Plan::query()
            ->orderBy('price_cents')
            ->get()
            ->map(fn (Plan $plan): array => [
                'id' => $plan->id,
                'name' => $plan->name,
                'max_monitors' => $plan->max_monitors,
                'min_interval_minutes' => $plan->min_interval_minutes,
                'price_cents' => $plan->price_cents,
                'price_label' => $plan->priceLabel(),
                'features' => $plan->features ?? [],
            ]);

        $invoices = SubscriptionInvoice::query()
            ->where('workspace_id', $workspace->id)
            ->latest()
            ->limit(20)
            ->get()
            ->map(fn (SubscriptionInvoice $invoice): array => [
                'id' => $invoice->id,
                'number' => $invoice->number,
                'amount_cents' => $invoice->amount_cents,
                'currency' => $invoice->currency,
                'status' => $invoice->status,
                'paid_at' => $invoice->paid_at?->toIso8601String(),
            ]);

        return Inertia::render('Subscription/Index', [
            'subscription' => $subscription ? [
                'plan_id' => $subscription->plan_id,
                'status' => $subscription->status,
                'current_period_start' => $subscription->current_period_start?->toIso8601String(),
                'current_period_end' => $subscription->current_period_end?->toIso8601String(),
            ] : null,
            'plans' => $plans,
            'usage' => [
                'monitors_used' => $summary['monitors_used'],
                'monitors_limit' => $summary['monitors_limit'],
                'min_interval_minutes' => $summary['min_interval_minutes'],
            ],
            'invoices' => $invoices,
            'canManage' => request()->user()->can('manageBilling', $workspace),
        ]);
    }

    public function changePlan(
        ChangePlanRequest $request,
        Workspace $workspace,
        SubscriptionService $subscriptions,
    ): RedirectResponse {
        $this->authorize('manageBilling', $workspace);

        $plan = Plan::query()->findOrFail($request->string('plan')->value());

        $subscriptions->changePlan($workspace, $plan, $request->user());

        return back()->with('success', "Plan changed to {$plan->name}.");
    }
}
