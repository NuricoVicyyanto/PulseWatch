<?php

namespace App\Services\Billing;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Workspace;

interface PaymentGateway
{
    /**
     * Apply a plan change with the configured provider.
     *
     * Manual mode records that no external charge was made. Real providers
     * (Stripe, Paddle, etc.) implement this interface in a later integration.
     */
    public function applyPlanChange(Workspace $workspace, Subscription $subscription, Plan $plan): string;
}
