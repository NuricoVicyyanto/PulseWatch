<?php

namespace App\Services\Monitoring;

use App\Enums\MonitorStatus;
use App\Models\MaintenanceWindow;
use App\Models\Monitor;
use App\Models\MonitorResult;
use App\Services\Notifications\NotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MonitorCheckService
{
    public function __construct(
        private readonly IncidentManager $incidents,
        private readonly NotificationService $notifications,
    ) {}

    public function record(Monitor $monitor, CheckOutcome $outcome): MonitorResult
    {
        $finalStatus = null;

        [$result, $notifications] = DB::transaction(function () use ($monitor, $outcome, &$finalStatus): array {
            $locked = Monitor::query()->whereKey($monitor->id)->lockForUpdate()->firstOrFail();

            $checkedAt = now();

            $result = MonitorResult::create([
                'workspace_id' => $locked->workspace_id,
                'monitor_id' => $locked->id,
                'checked_at' => $checkedAt,
                'status' => $outcome->successful ? MonitorStatus::Operational : MonitorStatus::Down,
                'status_code' => $outcome->statusCode,
                'response_time_ms' => $outcome->responseTimeMs,
                'error_type' => $outcome->errorType,
                'error_message' => $outcome->errorMessage,
                'ssl_expires_at' => $outcome->sslExpiresAt(),
                'ssl_issuer' => $outcome->sslIssuer(),
            ]);

            $notifications = [];
            $inMaintenance = MaintenanceWindow::query()
                ->where('monitor_id', $locked->id)
                ->active()
                ->exists();

            if ($inMaintenance) {
                $locked->status = MonitorStatus::Maintenance;
                $locked->consecutive_failures = 0;
                $locked->consecutive_successes = 0;
            } elseif ($outcome->successful) {
                $locked->consecutive_successes++;
                $locked->consecutive_failures = 0;

                $locked->status = $this->successStatus($locked);
                $notifications = $this->incidents->recordSuccess($locked);
            } else {
                $locked->consecutive_failures++;
                $locked->consecutive_successes = 0;

                $locked->status = $locked->consecutive_failures >= $locked->failure_threshold
                    ? MonitorStatus::Down
                    : ($locked->status === MonitorStatus::Operational ? MonitorStatus::Degraded : $locked->status);

                $notifications = $this->incidents->recordFailure($locked, $outcome->statusCode, $outcome->errorMessage);
            }

            $attributes = [
                'status' => $locked->status,
                'consecutive_failures' => $locked->consecutive_failures,
                'consecutive_successes' => $locked->consecutive_successes,
                'last_checked_at' => $checkedAt,
                'next_check_at' => $checkedAt->copy()->addMinutes($locked->interval_minutes),
            ];

            if ($outcome->ssl) {
                $attributes['ssl_expires_at'] = $outcome->sslExpiresAt();
                $attributes['ssl_issuer'] = $outcome->sslIssuer();
            }

            $locked->update($attributes);
            $finalStatus = $locked->status->value;

            return [$result, $notifications];
        });

        Log::info('monitor.checked', [
            'monitor_id' => $monitor->id,
            'workspace_id' => $monitor->workspace_id,
            'status' => $finalStatus,
            'maintenance' => $finalStatus === MonitorStatus::Maintenance->value,
            'status_code' => $outcome->statusCode,
            'response_time_ms' => $outcome->responseTimeMs,
            'error_type' => $outcome->errorType,
        ]);

        $workspace = $monitor->workspace;

        foreach ($notifications as $notification) {
            try {
                $this->notifications->dispatch(
                    $workspace,
                    $notification['event'],
                    $notification['title'],
                    $notification['message'],
                    $notification['incident'],
                    $monitor,
                    [
                        'Monitor' => $monitor->name,
                        'Status' => $outcome->successful ? 'Operational' : 'Down',
                    ],
                );
            } catch (\Throwable $exception) {
                // Alerting failures must never roll back or retry a recorded check.
                report($exception);
            }
        }

        return $result;
    }

    private function successStatus(Monitor $monitor): MonitorStatus
    {
        if (in_array($monitor->status, [MonitorStatus::Down, MonitorStatus::Recovering], true)) {
            return $monitor->consecutive_successes >= $monitor->recovery_threshold
                ? MonitorStatus::Operational
                : MonitorStatus::Recovering;
        }

        return MonitorStatus::Operational;
    }
}
