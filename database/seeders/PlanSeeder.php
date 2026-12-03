<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $features = [
            'free' => ['5 monitors', '5-minute checks', 'Email alerts', 'Public status page'],
        ];

        foreach (config('pulsewatch.plans') as $id => $plan) {
            Plan::query()->updateOrCreate(
                ['id' => $id],
                [
                    'name' => $plan['name'],
                    'max_monitors' => $plan['max_monitors'],
                    'min_interval_minutes' => $plan['min_interval_minutes'],
                    'price_cents' => $plan['price_cents'],
                    'features' => $features[$id] ?? [],
                ],
            );
        }
    }
}
