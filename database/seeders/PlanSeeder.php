<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $features = [
            'free' => ['1 workspace', 'Email alerts', 'Public status page'],
            'starter' => ['Email + Telegram alerts', 'SSL monitoring', '90-day history'],
            'business' => ['Priority monitoring', 'Advanced analytics', 'Audit logs'],
            'agency' => ['Unlimited team members', 'Agency reporting', 'Priority support'],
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
