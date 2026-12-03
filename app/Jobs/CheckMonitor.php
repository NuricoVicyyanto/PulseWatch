<?php

namespace App\Jobs;

use App\Models\Monitor;
use App\Services\Monitoring\MonitorCheckService;
use App\Services\Monitoring\MonitoringClient;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;

class CheckMonitor implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries;

    public int $timeout;

    public function __construct(public readonly string $monitorId)
    {
        $this->tries = (int) config('pulsewatch.monitoring.job_tries', 3);
        $this->timeout = (int) config('pulsewatch.monitoring.job_timeout_seconds', 90);
        $this->onQueue(config('pulsewatch.queues.monitoring'));
    }

    /**
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [
            (new WithoutOverlapping($this->monitorId))->expireAfter(120)->dontRelease(),
        ];
    }

    public function handle(MonitoringClient $client, MonitorCheckService $service): void
    {
        $monitor = Monitor::query()->find($this->monitorId);

        if (! $monitor || ! $monitor->is_enabled || $monitor->agent_id !== null) {
            return;
        }

        $service->record($monitor, $client->check($monitor));
    }
}
