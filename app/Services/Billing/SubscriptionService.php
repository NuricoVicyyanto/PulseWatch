<?php

namespace App\Services\Billing;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubscriptionService
{
    public function __construct(
        private readonly PaymentGateway $gateway,
        private readonly AuditLogger $audit,
    ) {}

    public function changePlan(Workspace $workspace, Plan $plan, User $actor): Subscription
    {
        if ($workspace->owner_id !== $actor->id) {
            abort(403);
        }

        $subscription = $workspace->subscription;

        if (! $subscription) {
            throw ValidationException::withMessages(['plan' => 'This workspace has no subscription.']);
        }

        $monitors = $workspace->monitors()->count();

        if ($monitors > $plan->max_monitors) {
            throw ValidationException::withMessages([
                'plan' => "You have {$monitors} monitors. The {$plan->name} plan allows {$plan->max_monitors}; remove or pause monitors first.",
            ]);
        }

        $tooFrequent = $workspace->monitors()
            ->where('interval_minutes', '<', $plan->min_interval_minutes)
            ->count();

        if ($tooFrequent > 0) {
            throw ValidationException::withMessages([
                'plan' => "{$tooFrequent} monitor(s) check faster than the {$plan->name} plan allows ({$plan->min_interval_minutes} minute minimum). Update their intervals first.",
            ]);
        }

        return DB::transaction(function () use ($workspace, $subscription, $plan, $actor): Subscription {
            $locked = Subscription::query()->whereKey($subscription->id)->lockForUpdate()->firstOrFail();
            $previous = $locked->plan_id;

            $reference = $this->gateway->applyPlanChange($workspace, $locked, $plan);

            $locked->update([
                'plan_id' => $plan->id,
                'status' => 'active',
                'current_period_start' => now(),
                'current_period_end' => now()->addMonth(),
            ]);

            $this->audit->log('subscription.plan_changed', $workspace, $locked, [
                'from' => $previous,
                'to' => $plan->id,
                'payment_reference' => $reference,
            ], $actor);

            return $locked->refresh();
        });
    }
}
