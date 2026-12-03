<?php

namespace Tests\Feature;

use App\Enums\WorkspaceRole;
use App\Models\Monitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\InteractsWithWorkspaces;
use Tests\TestCase;

class MonitorManagementTest extends TestCase
{
    use InteractsWithWorkspaces, RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'API health',
            'type' => 'api',
            'url' => 'https://93.184.216.34/health',
            'method' => 'GET',
            'headers' => [['key' => 'Authorization', 'value' => 'Bearer super-secret-token']],
            'body' => null,
            'expected_status' => 200,
            'expected_content' => 'ok',
            'timeout_seconds' => 30,
            'interval_minutes' => 5,
            'failure_threshold' => 3,
            'recovery_threshold' => 2,
            'is_enabled' => true,
            ...$overrides,
        ];
    }

    public function test_a_member_can_create_a_monitor_with_encrypted_headers(): void
    {
        $workspace = $this->makeWorkspace();
        $member = $this->addMember($workspace, WorkspaceRole::Member);

        $this->actingAs($member)
            ->post("/workspaces/{$workspace->slug}/monitors", $this->payload())
            ->assertRedirect();

        $monitor = $workspace->monitors()->firstOrFail();

        $this->assertSame('API health', $monitor->name);
        $this->assertSame('Bearer super-secret-token', $monitor->headers['Authorization']);

        $raw = DB::table('monitors')->where('id', $monitor->id)->value('headers');
        $this->assertStringNotContainsString('super-secret-token', (string) $raw);
    }

    public function test_free_plan_monitor_limit_is_enforced(): void
    {
        $workspace = $this->makeWorkspace();

        for ($i = 0; $i < 5; $i++) {
            Monitor::factory()->create([
                'workspace_id' => $workspace->id,
                'created_by' => $workspace->owner_id,
            ]);
        }

        $this->actingAs($workspace->owner)
            ->from("/workspaces/{$workspace->slug}/monitors/create")
            ->post("/workspaces/{$workspace->slug}/monitors", $this->payload(['name' => 'Sixth']))
            ->assertSessionHasErrors('monitor');

        $this->assertSame(5, $workspace->monitors()->count());
    }

    public function test_free_plan_minimum_interval_is_enforced(): void
    {
        $workspace = $this->makeWorkspace();

        $this->actingAs($workspace->owner)
            ->from("/workspaces/{$workspace->slug}/monitors/create")
            ->post("/workspaces/{$workspace->slug}/monitors", $this->payload(['interval_minutes' => 1]))
            ->assertSessionHasErrors('interval_minutes');
    }

    public function test_ssrf_unsafe_urls_are_rejected_by_validation(): void
    {
        $workspace = $this->makeWorkspace();

        foreach (['http://127.0.0.1', 'http://169.254.169.254/latest/meta-data', 'http://10.0.0.5'] as $url) {
            $this->actingAs($workspace->owner)
                ->from("/workspaces/{$workspace->slug}/monitors/create")
                ->post("/workspaces/{$workspace->slug}/monitors", $this->payload(['url' => $url]))
                ->assertSessionHasErrors('url');
        }

        $this->assertSame(0, $workspace->monitors()->count());
    }

    public function test_a_monitor_can_be_paused_and_resumed(): void
    {
        $workspace = $this->makeWorkspace();
        $monitor = Monitor::factory()->create(['workspace_id' => $workspace->id]);

        $this->actingAs($workspace->owner)
            ->patch("/workspaces/{$workspace->slug}/monitors/{$monitor->id}/pause")
            ->assertSessionHasNoErrors();

        $this->assertFalse($monitor->fresh()->is_enabled);
        $this->assertSame('paused', $monitor->fresh()->status->value);

        $this->actingAs($workspace->owner)
            ->patch("/workspaces/{$workspace->slug}/monitors/{$monitor->id}/resume")
            ->assertSessionHasNoErrors();

        $this->assertTrue($monitor->fresh()->is_enabled);
        $this->assertSame('operational', $monitor->fresh()->status->value);
    }

    public function test_monitors_are_isolated_per_workspace(): void
    {
        $workspaceA = $this->makeWorkspace(name: 'Alpha');
        $workspaceB = $this->makeWorkspace(name: 'Beta');

        $monitor = Monitor::factory()->create(['workspace_id' => $workspaceA->id]);

        $this->actingAs($workspaceB->owner)
            ->get("/workspaces/{$workspaceB->slug}/monitors/{$monitor->id}")
            ->assertNotFound();
    }

    public function test_maintenance_windows_can_be_scheduled_and_removed(): void
    {
        $workspace = $this->makeWorkspace();
        $monitor = Monitor::factory()->create(['workspace_id' => $workspace->id]);

        $this->actingAs($workspace->owner)
            ->post("/workspaces/{$workspace->slug}/monitors/{$monitor->id}/maintenance", [
                'title' => 'Database upgrade',
                'starts_at' => now()->addHour()->toDateTimeString(),
                'ends_at' => now()->addHours(2)->toDateTimeString(),
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('maintenance_windows', [
            'monitor_id' => $monitor->id,
            'title' => 'Database upgrade',
        ]);

        $window = $monitor->maintenanceWindows()->firstOrFail();

        $this->actingAs($workspace->owner)
            ->delete("/workspaces/{$workspace->slug}/monitors/{$monitor->id}/maintenance/{$window->id}")
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('maintenance_windows', ['id' => $window->id]);
    }
}
