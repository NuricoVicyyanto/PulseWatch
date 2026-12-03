<?php

namespace Tests\Feature;

use App\Models\Incident;
use App\Models\Monitor;
use App\Models\StatusPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\InteractsWithWorkspaces;
use Tests\TestCase;

class StatusPageTest extends TestCase
{
    use InteractsWithWorkspaces, RefreshDatabase;

    public function test_public_status_page_never_exposes_private_monitor_data(): void
    {
        $workspace = $this->makeWorkspace();

        $monitor = Monitor::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Checkout API',
            'url' => 'https://internal.example.com/secret',
            'headers' => ['Authorization' => 'Bearer private-token'],
        ]);

        $monitor->results()->create([
            'workspace_id' => $workspace->id,
            'checked_at' => now(),
            'status' => 'operational',
            'status_code' => 200,
            'response_time_ms' => 120,
        ]);

        $incident = Incident::create([
            'workspace_id' => $workspace->id,
            'monitor_id' => $monitor->id,
            'status' => 'resolved',
            'severity' => 'major',
            'started_at' => now()->subHour(),
            'resolved_at' => now()->subMinutes(20),
            'last_error' => 'Authorization: Bearer private-token failed',
        ]);

        $page = StatusPage::create([
            'workspace_id' => $workspace->id,
            'name' => 'Acme Status',
            'slug' => 'acme-status',
            'is_public' => true,
            'show_incidents' => true,
            'show_uptime' => true,
        ]);
        $page->monitors()->attach($monitor->id, ['display_order' => 0]);

        $active = $page->announcements()->create([
            'title' => 'Scheduled maintenance',
            'body' => 'Database maintenance on Saturday.',
            'type' => 'maintenance',
            'is_published' => true,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addDay(),
        ]);

        $page->announcements()->create([
            'title' => 'Internal draft',
            'body' => 'Not visible publicly.',
            'type' => 'info',
            'is_published' => false,
        ]);

        $this->get('/status/acme-status')
            ->assertOk()
            ->assertInertia(fn (Assert $assert) => $assert
                ->component('StatusPages/Public')
                ->has('monitors', 1)
                ->where('monitors.0.name', 'Checkout API')
                ->missing('monitors.0.url')
                ->missing('monitors.0.headers')
                ->has('incidents', 1)
                ->missing('incidents.0.last_error')
                ->missing('incidents.0.monitor_id')
                ->has('announcements', 1)
                ->where('announcements.0.title', 'Scheduled maintenance')
            );

        $this->assertNotNull($incident->fresh());
        $this->assertNotNull($active->fresh());
    }

    public function test_private_status_pages_are_not_publicly_accessible(): void
    {
        $workspace = $this->makeWorkspace();

        StatusPage::create([
            'workspace_id' => $workspace->id,
            'name' => 'Internal',
            'slug' => 'internal',
            'is_public' => false,
        ]);

        $this->get('/status/internal')->assertNotFound();
    }

    public function test_status_page_management_requires_workspace_access(): void
    {
        $workspace = $this->makeWorkspace();

        $this->actingAs($workspace->owner)
            ->get("/workspaces/{$workspace->slug}/status-pages")
            ->assertOk()
            ->assertInertia(fn (Assert $assert) => $assert->component('StatusPages/Index'));
    }

    public function test_owner_can_publish_and_remove_a_maintenance_announcement(): void
    {
        $workspace = $this->makeWorkspace();

        $page = StatusPage::create([
            'workspace_id' => $workspace->id,
            'name' => 'Acme Status',
            'slug' => 'announcement-status',
            'is_public' => true,
        ]);

        $this->actingAs($workspace->owner)
            ->post("/workspaces/{$workspace->slug}/status-pages/{$page->id}/announcements", [
                'title' => 'Database maintenance',
                'body' => 'Saturday 02:00–04:00 UTC.',
                'type' => 'maintenance',
                'is_published' => true,
                'starts_at' => now()->subHour()->toDateTimeString(),
                'ends_at' => now()->addDay()->toDateTimeString(),
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('status_page_announcements', [
            'status_page_id' => $page->id,
            'title' => 'Database maintenance',
            'type' => 'maintenance',
        ]);

        $announcement = $page->announcements()->firstOrFail();

        $this->get('/status/announcement-status')
            ->assertOk()
            ->assertInertia(fn (Assert $assert) => $assert
                ->component('StatusPages/Public')
                ->has('announcements', 1)
                ->where('announcements.0.title', 'Database maintenance')
            );

        $this->actingAs($workspace->owner)
            ->delete("/workspaces/{$workspace->slug}/status-pages/{$page->id}/announcements/{$announcement->id}")
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('status_page_announcements', ['id' => $announcement->id]);
    }
}
