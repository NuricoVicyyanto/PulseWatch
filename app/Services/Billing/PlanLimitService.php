<?php

namespace App\Services\Billing;

use App\Models\Plan;
use App\Models\Workspace;
use Illuminate\Validation\ValidationException;

class PlanLimitService
{
    public function planFor(Workspace $workspace): Plan
    {
        $planId = $workspace->subscription?->plan_id ?? 'free';

        return Plan::query()->find($planId)
            ?? Plan::query()->findOrFail('free');
    }

    /**
     * @return array{plan: Plan, monitors_used: int, monitors_limit: int, min_interval_minutes: int}
     */
    public function summary(Workspace $workspace): array
    {
        $plan = $this->planFor($workspace);

        return [
            'plan' => $plan,
            'monitors_used' => $workspace->monitors()->withTrashed(false)->count(),
            'monitors_limit' => $plan->max_monitors,
            'min_interval_minutes' => $plan->min_interval_minutes,
        ];
    }

    public function assertCanAddMonitor(Workspace $workspace): void
    {
        $plan = $this->planFor($workspace);
        $used = $workspace->monitors()->count();

        if ($used >= $plan->max_monitors) {
            throw ValidationException::withMessages([
                'monitor' => "Your {$plan->name} plan allows {$plan->max_monitors} monitors. Upgrade to add more.",
            ]);
        }
    }

    public function assertIntervalAllowed(Workspace $workspace, int $intervalMinutes): void
    {
        $plan = $this->planFor($workspace);

        if ($intervalMinutes < $plan->min_interval_minutes) {
            throw ValidationException::withMessages([
                'interval_minutes' => "Your {$plan->name} plan requires an interval of at least {$plan->min_interval_minutes} minutes.",
            ]);
        }
    }
}
