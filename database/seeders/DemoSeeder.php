<?php

namespace Database\Seeders;

use App\Enums\IncidentSeverity;
use App\Enums\IncidentStatus;
use App\Enums\MonitorStatus;
use App\Enums\MonitorType;
use App\Enums\WorkspaceRole;
use App\Models\Incident;
use App\Models\IncidentEvent;
use App\Models\Monitor;
use App\Models\StatusPage;
use App\Models\StatusPageAnnouncement;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::query()->firstOrCreate(
            ['email' => 'demo@pulsewatch.test'],
            [
                'name' => 'Demo Operator',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'is_admin' => true,
            ],
        );

        $workspace = Workspace::query()->where('slug', 'acme-cloud')->first();

        if (! $workspace) {
            $workspace = app(WorkspaceService::class)->create($owner, 'Acme Cloud');
            $workspace->update(['slug' => 'acme-cloud']);
        }

        $this->seedMembers($workspace, $owner);
        $this->seedMonitors($workspace, $owner);
        $this->seedStatusPage($workspace);

        $this->command?->info('Demo ready: demo@pulsewatch.test / password');
    }

    private function seedMembers(Workspace $workspace, User $owner): void
    {
        $members = [
            ['admin@pulsewatch.test', 'Ava Admin', WorkspaceRole::Admin],
            ['member@pulsewatch.test', 'Mia Member', WorkspaceRole::Member],
            ['viewer@pulsewatch.test', 'Vic Viewer', WorkspaceRole::Viewer],
        ];

        foreach ($members as [$email, $name, $role]) {
            $user = User::query()->firstOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                ],
            );

            WorkspaceMember::query()->firstOrCreate(
                ['workspace_id' => $workspace->id, 'user_id' => $user->id],
                ['role' => $role, 'joined_at' => now()],
            );
        }
    }

    private function seedMonitors(Workspace $workspace, User $owner): void
    {
        if ($workspace->monitors()->exists()) {
            return;
        }

        $definitions = [
            [
                'name' => 'Marketing website',
                'type' => MonitorType::Website,
                'url' => 'https://example.com',
                'method' => 'GET',
                'interval_minutes' => 5,
                'failure_threshold' => 3,
                'recovery_threshold' => 2,
            ],
            [
                'name' => 'Public API health',
                'type' => MonitorType::Api,
                'url' => 'https://example.com/api/health',
                'method' => 'GET',
                'expected_status' => 200,
                'expected_content' => 'ok',
                'interval_minutes' => 1,
                'failure_threshold' => 2,
                'recovery_threshold' => 2,
                'ssl_expires_at' => now()->addDays(9),
                'ssl_issuer' => "Let's Encrypt",
            ],
            [
                'name' => 'Checkout API',
                'type' => MonitorType::Api,
                'url' => 'https://example.com/api/checkout',
                'method' => 'POST',
                'headers' => ['Authorization' => 'Bearer demo-token'],
                'body' => '{"cart_id":"demo"}',
                'interval_minutes' => 2,
                'failure_threshold' => 2,
                'recovery_threshold' => 2,
            ],
            [
                'name' => 'Staging dashboard',
                'type' => MonitorType::Website,
                'url' => 'https://staging.example.com',
                'method' => 'GET',
                'interval_minutes' => 5,
                'is_enabled' => false,
                'status' => MonitorStatus::Paused,
                'next_check_at' => null,
            ],
        ];

        foreach ($definitions as $definition) {
            $enabled = $definition['is_enabled'] ?? true;

            $monitor = Monitor::create([
                ...$definition,
                'workspace_id' => $workspace->id,
                'created_by' => $owner->id,
                'expected_status' => $definition['expected_status'] ?? 200,
                'timeout_seconds' => 30,
                'is_enabled' => $enabled,
                'status' => $definition['status'] ?? MonitorStatus::Operational,
                'last_checked_at' => $enabled ? now()->subMinutes(2) : null,
                'next_check_at' => $definition['next_check_at'] ?? ($enabled ? now()->addMinutes($definition['interval_minutes']) : null),
            ]);

            $monitor->refresh();

            if ($monitor->is_enabled) {
                $this->seedResults($monitor);
            }
        }

        $api = $workspace->monitors()->where('name', 'Public API health')->first();
        $checkout = $workspace->monitors()->where('name', 'Checkout API')->first();

        if ($api) {
            $resolved = Incident::create([
                'workspace_id' => $workspace->id,
                'monitor_id' => $api->id,
                'status' => IncidentStatus::Resolved,
                'severity' => IncidentSeverity::Major,
                'started_at' => now()->subDays(3)->subMinutes(20),
                'resolved_at' => now()->subDays(3)->subMinutes(5),
                'failure_count' => 3,
                'last_error' => 'Expected HTTP 200, received 503.',
            ]);

            IncidentEvent::create([
                'incident_id' => $resolved->id,
                'type' => 'created',
                'message' => 'Monitor Public API health failed three consecutive checks.',
                'occurred_at' => $resolved->started_at,
            ]);
            IncidentEvent::create([
                'incident_id' => $resolved->id,
                'type' => 'resolved',
                'message' => 'Service recovered and two consecutive checks succeeded.',
                'occurred_at' => $resolved->resolved_at,
            ]);
        }

        if ($checkout) {
            $active = Incident::create([
                'workspace_id' => $workspace->id,
                'monitor_id' => $checkout->id,
                'status' => IncidentStatus::Recovering,
                'severity' => IncidentSeverity::Critical,
                'started_at' => now()->subMinutes(38),
                'failure_count' => 4,
                'last_error' => 'Connection timed out after 30 seconds.',
            ]);

            IncidentEvent::create([
                'incident_id' => $active->id,
                'type' => 'created',
                'message' => 'Checkout API began timing out during the latest check window.',
                'occurred_at' => $active->started_at,
            ]);

            $checkout->update([
                'status' => MonitorStatus::Down,
                'consecutive_failures' => 4,
                'consecutive_successes' => 0,
            ]);

            $latest = $checkout->results()->latest('checked_at')->first();

            if ($latest) {
                $latest->update([
                    'status' => MonitorStatus::Down,
                    'status_code' => null,
                    'response_time_ms' => null,
                    'error_type' => 'timeout',
                    'error_message' => 'Connection timed out after 30 seconds.',
                ]);
            }
        }
    }

    private function seedResults(Monitor $monitor): void
    {
        $rows = [];
        $start = now()->subMinutes(2)->subHours(90 * 24 - 1);

        for ($i = 0; $i < 90 * 24; $i++) {
            $checkedAt = $start->copy()->addMinutes($i * 60);
            $down = $monitor->name === 'Checkout API' && $checkedAt->greaterThan(now()->subMinutes(40));
            $slow = $checkedAt->hour >= 9 && $checkedAt->hour <= 11;

            $rows[] = [
                'id' => (string) Str::uuid(),
                'workspace_id' => $monitor->workspace_id,
                'monitor_id' => $monitor->id,
                'checked_at' => $checkedAt,
                'status' => $down ? MonitorStatus::Down->value : MonitorStatus::Operational->value,
                'status_code' => $down ? null : 200,
                'response_time_ms' => $down ? null : ($slow ? random_int(420, 780) : random_int(85, 260)),
                'error_type' => $down ? 'timeout' : null,
                'error_message' => $down ? 'Connection timed out after 30 seconds.' : null,
                'ssl_expires_at' => $monitor->ssl_expires_at,
                'ssl_issuer' => $monitor->ssl_issuer,
                'created_at' => $checkedAt,
                'updated_at' => $checkedAt,
            ];
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('monitor_results')->insert($chunk);
        }
    }

    private function seedStatusPage(Workspace $workspace): void
    {
        $page = StatusPage::query()->firstOrCreate(
            ['slug' => 'acme-status'],
            [
                'workspace_id' => $workspace->id,
                'name' => 'Acme Cloud Status',
                'description' => 'Live availability for Acme Cloud products and APIs.',
                'is_public' => true,
                'show_incidents' => true,
                'show_uptime' => true,
            ],
        );

        $page->monitors()->sync(
            $workspace->monitors()
                ->where('is_enabled', true)
                ->pluck('id')
                ->values()
                ->mapWithKeys(fn ($id, $index): array => [$id => ['display_order' => $index]])
                ->all(),
        );

        StatusPageAnnouncement::query()->firstOrCreate(
            [
                'status_page_id' => $page->id,
                'title' => 'Scheduled database maintenance',
            ],
            [
                'body' => 'We will perform routine PostgreSQL maintenance on Saturday from 02:00 to 04:00 UTC. Brief failover events may occur.',
                'type' => 'maintenance',
                'is_published' => true,
                'starts_at' => now()->subHour(),
                'ends_at' => now()->addDays(2),
            ],
        );
    }
}
