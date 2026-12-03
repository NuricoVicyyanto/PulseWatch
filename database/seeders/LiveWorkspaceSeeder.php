<?php

namespace Database\Seeders;

use App\Enums\MonitorStatus;
use App\Enums\MonitorType;
use App\Models\Monitor;
use App\Models\StatusPage;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class LiveWorkspaceSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::query()->firstOrCreate(
            ['email' => 'demo@pulsewatch.test'],
            [
                'name' => 'PulseWatch Admin',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'is_admin' => true,
            ],
        );

        $workspace = Workspace::query()->where('slug', 'pulsewatch-live')->first();

        if (! $workspace) {
            $workspace = app(WorkspaceService::class)->create($owner, 'PulseWatch Live');
            $workspace->update(['slug' => 'pulsewatch-live']);
        }

        $this->seedMonitors($workspace, $owner);
        $this->seedStatusPage($workspace);

        $this->command?->info('Live workspace ready: demo@pulsewatch.test / password');
        $this->command?->info('Run monitors:dispatch and a queue worker to collect real results.');
    }

    private function seedMonitors(Workspace $workspace, User $owner): void
    {
        if ($workspace->monitors()->exists()) {
            return;
        }

        $targets = [
            [
                'name' => 'Example Domain',
                'type' => MonitorType::Website,
                'url' => 'https://example.com',
                'expected_content' => 'Example Domain',
            ],
            [
                'name' => 'GitHub API',
                'type' => MonitorType::Api,
                'url' => 'https://api.github.com',
                'expected_content' => 'current_user_url',
            ],
            [
                'name' => 'Cloudflare Trace',
                'type' => MonitorType::Api,
                'url' => 'https://www.cloudflare.com/cdn-cgi/trace',
                'expected_content' => 'h=www.cloudflare.com',
            ],
            [
                'name' => 'HTTPBin JSON',
                'type' => MonitorType::Api,
                'url' => 'https://httpbin.org/get',
                'expected_content' => 'url',
            ],
            [
                'name' => 'Google No Content',
                'type' => MonitorType::Website,
                'url' => 'https://www.google.com/generate_204',
                'expected_status' => 204,
            ],
        ];

        foreach ($targets as $target) {
            Monitor::create([
                ...$target,
                'workspace_id' => $workspace->id,
                'created_by' => $owner->id,
                'method' => 'GET',
                'expected_status' => $target['expected_status'] ?? 200,
                'timeout_seconds' => 20,
                'interval_minutes' => 5,
                'failure_threshold' => 3,
                'recovery_threshold' => 2,
                'is_enabled' => true,
                'status' => MonitorStatus::Operational,
                'next_check_at' => now(),
            ]);
        }
    }

    private function seedStatusPage(Workspace $workspace): void
    {
        $page = StatusPage::query()->firstOrCreate(
            ['slug' => 'pulsewatch-live'],
            [
                'workspace_id' => $workspace->id,
                'name' => 'PulseWatch Live Status',
                'description' => 'Real checks against public websites and APIs.',
                'is_public' => true,
                'show_incidents' => true,
                'show_uptime' => true,
            ],
        );

        $page->monitors()->sync(
            $workspace->monitors()
                ->orderBy('name')
                ->pluck('id')
                ->mapWithKeys(fn ($id, $index): array => [$id => ['display_order' => $index]])
                ->all(),
        );
    }
}
