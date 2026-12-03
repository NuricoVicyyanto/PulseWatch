<?php

namespace Tests\Unit;

use Tests\TestCase;

class PlanLimitsTest extends TestCase
{
    public function test_defines_the_free_plan_limits(): void
    {
        $plans = config('pulsewatch.plans');

        $this->assertIsArray($plans);
        $this->assertCount(1, $plans);

        $this->assertSame(5, $plans['free']['max_monitors']);
        $this->assertSame(5, $plans['free']['min_interval_minutes']);
    }
}
