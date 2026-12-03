<?php

namespace Tests\Feature;

use App\Enums\IncidentSeverity;
use App\Enums\IncidentStatus;
use App\Models\Incident;
use App\Models\Monitor;
use App\Models\StatusPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithWorkspaces;
use Tests\TestCase;

class PageSmokeTest extends TestCase
{
    use InteractsWithWorkspaces, RefreshDatabase;

    public function test_every_workspace_page_renders_for_an_owner(): void
    {
        $workspace = $this->makeWorkspace();
        $owner = $workspace->owner;
        $owner->update(['is_admin' => true]);

        $monitor = Monitor::factory()->create([
            'workspace_id' => $workspace->id,
            'created_by' => $owner->id,
        ]);

        $monitor->results()->create([
            'workspace_id' => $workspace->id,
            'checked_at' => now(),
            'status' => 'operational',
            'status_code' => 200,
            'response_time_ms' => 140,
        ]);

        $incident = Incident::create([
            'workspace_id' => $workspace->id,
            'monitor_id' => $monitor->id,
            'status' => IncidentStatus::Resolved,
            'severity' => IncidentSeverity::Major,
            'started_at' => now()->subHour(),
            'resolved_at' => now()->subMinutes(30),
        ]);

        $statusPage = StatusPage::create([
            'workspace_id' => $workspace->id,
            'name' => 'Acme Status',
            'slug' => 'acme-status-smoke',
            'is_public' => true,
        ]);
        $statusPage->monitors()->attach($monitor->id, ['display_order' => 0]);

        $urls = [
            "/workspaces/{$workspace->slug}",
            "/workspaces/{$workspace->slug}/monitors",
            "/workspaces/{$workspace->slug}/monitors/create",
            "/workspaces/{$workspace->slug}/monitors/{$monitor->id}",
            "/workspaces/{$workspace->slug}/monitors/{$monitor->id}/edit",
            "/workspaces/{$workspace->slug}/incidents",
            "/workspaces/{$workspace->slug}/incidents/{$incident->id}",
            "/workspaces/{$workspace->slug}/status-pages",
            "/workspaces/{$workspace->slug}/status-pages/create",
            "/workspaces/{$workspace->slug}/status-pages/{$statusPage->id}/edit",
            "/workspaces/{$workspace->slug}/analytics",
            "/workspaces/{$workspace->slug}/team",
            "/workspaces/{$workspace->slug}/notifications",
            "/workspaces/{$workspace->slug}/integrations",
            "/workspaces/{$workspace->slug}/subscription",
            "/workspaces/{$workspace->slug}/settings",
            "/workspaces/{$workspace->slug}/audit-logs",
            '/admin',
        ];

        foreach ($urls as $url) {
            $this->actingAs($owner)->get($url)->assertOk();
        }

        $this->get('/status/acme-status-smoke')->assertOk();
    }
}
