<?php

namespace Tests\Feature;

use App\Jobs\CheckMonitor;
use App\Models\Agent;
use App\Models\Monitor;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\InteractsWithWorkspaces;
use Tests\TestCase;

class AgentTest extends TestCase
{
    use InteractsWithWorkspaces, RefreshDatabase;

    /**
     * @return array{0: Agent, 1: string}
     */
    private function agentFor(Workspace $workspace): array
    {
        [$plain, $hash] = Agent::newToken();

        $agent = $workspace->agents()->create([
            'name' => 'Office network',
            'token_hash' => $hash,
            'created_by' => $workspace->owner_id,
        ]);

        return [$agent, $plain];
    }

    public function test_agents_can_claim_and_submit_checks(): void
    {
        $workspace = $this->makeWorkspace();
        [$agent, $token] = $this->agentFor($workspace);

        $monitor = Monitor::factory()->create([
            'workspace_id' => $workspace->id,
            'agent_id' => $agent->id,
            'next_check_at' => now()->subMinute(),
            'url' => 'http://10.0.0.12/health',
        ]);

        $headers = ['Authorization' => "Bearer {$token}"];

        $this->getJson('/api/agent/jobs', $headers)
            ->assertOk()
            ->assertJsonCount(1, 'jobs')
            ->assertJsonPath('jobs.0.id', $monitor->id)
            ->assertJsonPath('jobs.0.url', 'http://10.0.0.12/health');

        $this->assertTrue($monitor->fresh()->next_check_at->isFuture());

        $this->getJson('/api/agent/jobs', $headers)
            ->assertOk()
            ->assertJsonCount(0, 'jobs');

        $this->postJson("/api/agent/jobs/{$monitor->id}/result", [
            'successful' => true,
            'status_code' => 200,
            'response_time_ms' => 92,
        ], $headers)
            ->assertStatus(202);

        $this->assertDatabaseHas('monitor_results', [
            'monitor_id' => $monitor->id,
            'status' => 'operational',
            'response_time_ms' => 92,
        ]);
        $this->assertSame('operational', $monitor->fresh()->status->value);
    }

    public function test_agent_endpoints_require_a_valid_token(): void
    {
        $this->getJson('/api/agent/jobs')->assertUnauthorized();
        $this->getJson('/api/agent/jobs', ['Authorization' => 'Bearer invalid'])->assertUnauthorized();
    }

    public function test_agents_cannot_submit_results_for_other_monitors(): void
    {
        $workspace = $this->makeWorkspace();
        [$agent, $token] = $this->agentFor($workspace);
        $other = Monitor::factory()->create(['workspace_id' => $workspace->id]);

        $this->postJson("/api/agent/jobs/{$other->id}/result", [
            'successful' => true,
            'status_code' => 200,
        ], ['Authorization' => "Bearer {$token}"])
            ->assertNotFound();

        $this->assertSame(0, $other->results()->count());
    }

    public function test_cloud_scheduler_skips_agent_monitors(): void
    {
        Queue::fake();

        $workspace = $this->makeWorkspace();
        [$agent] = $this->agentFor($workspace);

        Monitor::factory()->create([
            'workspace_id' => $workspace->id,
            'agent_id' => $agent->id,
            'next_check_at' => now()->subMinute(),
        ]);

        $this->artisan('monitors:dispatch')->assertSuccessful();

        Queue::assertNotPushed(CheckMonitor::class);
    }

    public function test_owners_can_create_agents_and_tokens_are_hashed(): void
    {
        $workspace = $this->makeWorkspace();

        $this->actingAs($workspace->owner)
            ->get("/workspaces/{$workspace->slug}/agents")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Agents/Index'));

        $response = $this->actingAs($workspace->owner)
            ->post("/workspaces/{$workspace->slug}/agents", ['name' => 'Office network']);

        $response->assertSessionHas('agent_token');

        $token = session('agent_token');
        $agent = Agent::query()->firstOrFail();

        $this->assertStringStartsWith('pw_agent_', $token);
        $this->assertNotSame($token, $agent->token_hash);
        $this->assertSame(Agent::hashToken($token), $agent->token_hash);
        $this->assertArrayNotHasKey('token_hash', $agent->toArray());
    }

    public function test_monitors_with_an_agent_accept_private_urls(): void
    {
        $workspace = $this->makeWorkspace();
        [$agent] = $this->agentFor($workspace);

        $this->actingAs($workspace->owner)
            ->post("/workspaces/{$workspace->slug}/monitors", [
                'name' => 'Internal API',
                'type' => 'api',
                'url' => 'http://10.0.0.12/health',
                'method' => 'GET',
                'expected_status' => 200,
                'timeout_seconds' => 30,
                'interval_minutes' => 5,
                'failure_threshold' => 3,
                'recovery_threshold' => 2,
                'is_enabled' => true,
                'agent_id' => $agent->id,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame($agent->id, $workspace->monitors()->firstOrFail()->agent_id);
    }
}
