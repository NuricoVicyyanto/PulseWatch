<?php

namespace Tests\Feature;

use App\Jobs\CheckMonitor;
use App\Models\Incident;
use App\Models\MaintenanceWindow;
use App\Models\Monitor;
use App\Services\Monitoring\CheckOutcome;
use App\Services\Monitoring\MonitoringClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Mockery;
use Tests\Concerns\InteractsWithWorkspaces;
use Tests\TestCase;

class MonitoringEngineTest extends TestCase
{
    use InteractsWithWorkspaces, RefreshDatabase;

    public function test_failed_checks_create_a_single_incident(): void
    {
        Notification::fake();

        $workspace = $this->makeWorkspace();
        $monitor = Monitor::factory()->create([
            'workspace_id' => $workspace->id,
            'failure_threshold' => 3,
            'recovery_threshold' => 2,
        ]);

        $client = Mockery::mock(MonitoringClient::class);
        $client->shouldReceive('check')->times(3)->andReturn(
            new CheckOutcome(false, null, 1000, 'timeout', 'Connection timed out.'),
        );
        $this->app->instance(MonitoringClient::class, $client);

        for ($i = 0; $i < 3; $i++) {
            CheckMonitor::dispatchSync($monitor->id);
        }

        $monitor->refresh();

        $this->assertSame('down', $monitor->status->value);
        $this->assertSame(3, $monitor->consecutive_failures);
        $this->assertSame(3, $monitor->results()->count());
        $this->assertSame(1, Incident::query()->where('monitor_id', $monitor->id)->count());

        $incident = Incident::query()->where('monitor_id', $monitor->id)->firstOrFail();
        $this->assertNull($incident->resolved_at);
        $this->assertSame('down', $incident->status->value);
        $this->assertDatabaseHas('incident_events', ['incident_id' => $incident->id, 'type' => 'created']);
    }

    public function test_a_fourth_failure_does_not_duplicate_the_incident(): void
    {
        Notification::fake();

        $workspace = $this->makeWorkspace();
        $monitor = Monitor::factory()->create([
            'workspace_id' => $workspace->id,
            'failure_threshold' => 2,
            'recovery_threshold' => 2,
        ]);

        $client = Mockery::mock(MonitoringClient::class);
        $client->shouldReceive('check')->times(3)->andReturn(
            new CheckOutcome(false, null, 1000, 'timeout', 'Timed out.'),
        );
        $this->app->instance(MonitoringClient::class, $client);

        for ($i = 0; $i < 3; $i++) {
            CheckMonitor::dispatchSync($monitor->id);
        }

        $this->assertSame(1, Incident::query()->where('monitor_id', $monitor->id)->count());
    }

    public function test_recovery_resolves_the_incident_after_the_threshold(): void
    {
        Notification::fake();

        $workspace = $this->makeWorkspace();
        $monitor = Monitor::factory()->create([
            'workspace_id' => $workspace->id,
            'failure_threshold' => 1,
            'recovery_threshold' => 2,
        ]);

        $failure = Mockery::mock(MonitoringClient::class);
        $failure->shouldReceive('check')->once()->andReturn(
            new CheckOutcome(false, 500, 300, 'unexpected_status', 'Expected 200, received 500.'),
        );
        $this->app->instance(MonitoringClient::class, $failure);

        CheckMonitor::dispatchSync($monitor->id);

        $this->assertSame(1, Incident::query()->where('monitor_id', $monitor->id)->count());

        $success = Mockery::mock(MonitoringClient::class);
        $success->shouldReceive('check')->twice()->andReturn(
            new CheckOutcome(true, 200, 120),
        );
        $this->app->instance(MonitoringClient::class, $success);

        CheckMonitor::dispatchSync($monitor->id);

        $incident = Incident::query()->where('monitor_id', $monitor->id)->firstOrFail();
        $this->assertSame('recovering', $monitor->fresh()->status->value);
        $this->assertSame('recovering', $incident->fresh()->status->value);
        $this->assertNull($incident->fresh()->resolved_at);

        CheckMonitor::dispatchSync($monitor->id);

        $this->assertSame('operational', $monitor->fresh()->status->value);
        $this->assertNotNull($incident->fresh()->resolved_at);
        $this->assertSame('resolved', $incident->fresh()->status->value);
        $this->assertDatabaseHas('incident_events', ['incident_id' => $incident->id, 'type' => 'resolved']);
    }

    public function test_active_maintenance_window_suppresses_incidents_and_alerts(): void
    {
        Notification::fake();

        $workspace = $this->makeWorkspace();
        $monitor = Monitor::factory()->create([
            'workspace_id' => $workspace->id,
            'failure_threshold' => 1,
            'recovery_threshold' => 1,
        ]);

        $window = MaintenanceWindow::create([
            'workspace_id' => $workspace->id,
            'monitor_id' => $monitor->id,
            'title' => 'Database upgrade',
            'starts_at' => now()->subMinutes(5),
            'ends_at' => now()->addMinutes(30),
        ]);

        $failure = Mockery::mock(MonitoringClient::class);
        $failure->shouldReceive('check')->once()->andReturn(
            new CheckOutcome(false, 500, 300, 'unexpected_status', 'Expected 200, received 500.'),
        );
        $this->app->instance(MonitoringClient::class, $failure);

        CheckMonitor::dispatchSync($monitor->id);

        $this->assertSame('maintenance', $monitor->fresh()->status->value);
        $this->assertSame(0, Incident::query()->where('monitor_id', $monitor->id)->count());
        $this->assertSame(1, $monitor->results()->count());
        Notification::assertNothingSent();

        $window->update(['ends_at' => now()->subMinute()]);

        $failureAfter = Mockery::mock(MonitoringClient::class);
        $failureAfter->shouldReceive('check')->once()->andReturn(
            new CheckOutcome(false, 500, 300, 'unexpected_status', 'Expected 200, received 500.'),
        );
        $this->app->instance(MonitoringClient::class, $failureAfter);

        CheckMonitor::dispatchSync($monitor->id);

        $this->assertSame(1, Incident::query()->where('monitor_id', $monitor->id)->count());
        $this->assertSame('down', $monitor->fresh()->status->value);
    }

    public function test_scheduler_dispatches_a_due_monitor_only_once(): void
    {
        Queue::fake();

        $workspace = $this->makeWorkspace();
        $monitor = Monitor::factory()->create([
            'workspace_id' => $workspace->id,
            'next_check_at' => now()->subMinute(),
        ]);

        $this->artisan('monitors:dispatch')->assertSuccessful();

        Queue::assertPushed(CheckMonitor::class, 1);
        $this->assertTrue($monitor->fresh()->next_check_at->isFuture());

        $this->artisan('monitors:dispatch')->assertSuccessful();

        Queue::assertPushed(CheckMonitor::class, 1);
    }
}
