<?php

namespace Database\Factories;

use App\Enums\MonitorStatus;
use App\Enums\MonitorType;
use App\Models\Monitor;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Monitor>
 */
class MonitorFactory extends Factory
{
    protected $model = Monitor::class;

    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'name' => fake()->words(2, true),
            'type' => MonitorType::Website,
            'url' => 'https://example.com',
            'method' => 'GET',
            'expected_status' => 200,
            'timeout_seconds' => 30,
            'interval_minutes' => 5,
            'failure_threshold' => 3,
            'recovery_threshold' => 2,
            'is_enabled' => true,
            'status' => MonitorStatus::Operational,
            'next_check_at' => now(),
        ];
    }
}
