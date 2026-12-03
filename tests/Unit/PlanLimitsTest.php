<?php

namespace Tests\Unit;

use Tests\TestCase;

class PlanLimitsTest extends TestCase
{
    public function test_defines_every_subscription_plan_with_consistent_limits(): void
    {
        $plans = config('pulsewatch.plans');

        $this->assertIsArray($plans);
        $this->assertCount(4, $plans);

        $this->assertSame(5, $plans['free']['max_monitors']);
        $this->assertSame(5, $plans['free']['min_interval_minutes']);

        foreach (['starter', 'business', 'agency'] as $plan) {
            $this->assertSame(1, $plans[$plan]['min_interval_minutes']);
        }

        $limits = array_column($plans, 'max_monitors');
        $sorted = $limits;
        sort($sorted);

        $this->assertSame($sorted, $limits, 'Plan monitor limits must be strictly ascending.');
    }
}
