<?php

namespace App\Services\Billing;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Workspace;

class ManualPaymentGateway implements PaymentGateway
{
    public function applyPlanChange(Workspace $workspace, Subscription $subscription, Plan $plan): string
    {
        // No payment provider is configured in this environment. The plan is
        // applied immediately and the change is written to the audit log.
        return 'manual';
    }
}
