<?php

namespace Tests\Feature;

use App\Enums\WorkspaceRole;
use App\Models\Monitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithWorkspaces;
use Tests\TestCase;

class SubscriptionTest extends TestCase
{
    use InteractsWithWorkspaces, RefreshDatabase;

    public function test_owner_can_change_the_plan(): void
    {
        $workspace = $this->makeWorkspace();

        $this->actingAs($workspace->owner)
            ->patch("/workspaces/{$workspace->slug}/subscription/plan", ['plan' => 'starter'])
            ->assertSessionHasNoErrors();

        $this->assertSame('starter', $workspace->subscription->fresh()->plan_id);
        $this->assertDatabaseHas('audit_logs', [
            'workspace_id' => $workspace->id,
            'action' => 'subscription.plan_changed',
        ]);
    }

    public function test_non_owners_cannot_change_the_plan(): void
    {
        $workspace = $this->makeWorkspace();
        $admin = $this->addMember($workspace, WorkspaceRole::Admin);

        $this->actingAs($admin)
            ->patch("/workspaces/{$workspace->slug}/subscription/plan", ['plan' => 'business'])
            ->assertForbidden();

        $this->assertSame('free', $workspace->subscription->fresh()->plan_id);
    }

    public function test_downgrade_is_blocked_when_monitor_usage_exceeds_the_target_plan(): void
    {
        $workspace = $this->makeWorkspace();
        $workspace->subscription()->update(['plan_id' => 'starter']);

        for ($i = 0; $i < 6; $i++) {
            Monitor::factory()->create(['workspace_id' => $workspace->id]);
        }

        $this->actingAs($workspace->owner)
            ->from("/workspaces/{$workspace->slug}/subscription")
            ->patch("/workspaces/{$workspace->slug}/subscription/plan", ['plan' => 'free'])
            ->assertSessionHasErrors('plan');

        $this->assertSame('starter', $workspace->subscription->fresh()->plan_id);
    }

    public function test_starter_plan_allows_one_minute_intervals(): void
    {
        $workspace = $this->makeWorkspace();
        $workspace->subscription()->update(['plan_id' => 'starter']);

        $this->actingAs($workspace->owner)
            ->post("/workspaces/{$workspace->slug}/monitors", [
                'name' => 'Fast check',
                'type' => 'website',
                'url' => 'https://93.184.216.34',
                'method' => 'GET',
                'expected_status' => 200,
                'timeout_seconds' => 30,
                'interval_minutes' => 1,
                'failure_threshold' => 3,
                'recovery_threshold' => 2,
                'is_enabled' => true,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, $workspace->monitors()->firstOrFail()->interval_minutes);
    }

    public function test_downgrade_is_blocked_when_an_interval_is_faster_than_the_target_plan(): void
    {
        $workspace = $this->makeWorkspace();
        $workspace->subscription()->update(['plan_id' => 'starter']);

        Monitor::factory()->create([
            'workspace_id' => $workspace->id,
            'interval_minutes' => 1,
        ]);

        $this->actingAs($workspace->owner)
            ->from("/workspaces/{$workspace->slug}/subscription")
            ->patch("/workspaces/{$workspace->slug}/subscription/plan", ['plan' => 'free'])
            ->assertSessionHasErrors('plan');

        $this->assertSame('starter', $workspace->subscription->fresh()->plan_id);
    }
}
