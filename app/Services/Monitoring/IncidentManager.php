<?php

namespace App\Services\Monitoring;

use App\Enums\IncidentSeverity;
use App\Enums\IncidentStatus;
use App\Enums\NotificationEvent;
use App\Models\Incident;
use App\Models\IncidentEvent;
use App\Models\Monitor;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class IncidentManager
{
    /**
     * Evaluate a failed check and return notifications to dispatch.
     *
     * @return array<int, array{event: NotificationEvent, incident: Incident|null, title: string, message: string}>
     */
    public function recordFailure(Monitor $monitor, ?int $statusCode, ?string $error): array
    {
        if ($monitor->consecutive_failures < $monitor->failure_threshold) {
            return [];
        }

        $incident = Incident::query()
            ->where('monitor_id', $monitor->id)
            ->whereNull('resolved_at')
            ->lockForUpdate()
            ->first();

        if ($incident) {
            $incident->update([
                'failure_count' => $incident->failure_count + 1,
                'last_error' => $error,
                'status' => IncidentStatus::Down,
            ]);

            return [];
        }

        try {
            $incident = DB::transaction(fn (): Incident => Incident::create([
                'workspace_id' => $monitor->workspace_id,
                'monitor_id' => $monitor->id,
                'status' => IncidentStatus::Down,
                'severity' => IncidentSeverity::Major,
                'started_at' => now(),
                'failure_count' => $monitor->consecutive_failures,
                'last_error' => $error,
            ]));
        } catch (QueryException $exception) {
            // The partial unique index guarantees a single active incident.
            if (! $this->isUniqueViolation($exception)) {
                throw $exception;
            }

            return [];
        }

        IncidentEvent::create([
            'incident_id' => $incident->id,
            'type' => 'created',
            'message' => "Monitor {$monitor->name} is down after {$monitor->consecutive_failures} consecutive failures.",
            'metadata' => [
                'status_code' => $statusCode,
                'error' => $error,
            ],
            'occurred_at' => now(),
        ]);

        $message = "Monitor {$monitor->name} is down.".(filled($error) ? " Error: {$error}" : '');

        return [
            [
                'event' => NotificationEvent::MonitorDown,
                'incident' => $incident,
                'title' => "{$monitor->name} is down",
                'message' => $message,
            ],
            [
                'event' => NotificationEvent::IncidentCreated,
                'incident' => $incident,
                'title' => "New incident: {$monitor->name}",
                'message' => "An incident was opened for {$monitor->name}. {$message}",
            ],
        ];
    }

    /**
     * Evaluate a successful check and return notifications to dispatch.
     *
     * @return array<int, array{event: NotificationEvent, incident: Incident|null, title: string, message: string}>
     */
    public function recordSuccess(Monitor $monitor): array
    {
        $incident = Incident::query()
            ->where('monitor_id', $monitor->id)
            ->whereNull('resolved_at')
            ->lockForUpdate()
            ->first();

        if (! $incident) {
            return [];
        }

        if ($monitor->consecutive_successes >= $monitor->recovery_threshold) {
            $incident->update([
                'status' => IncidentStatus::Resolved,
                'resolved_at' => now(),
            ]);

            IncidentEvent::create([
                'incident_id' => $incident->id,
                'type' => 'resolved',
                'message' => "Monitor {$monitor->name} recovered after {$monitor->consecutive_successes} successful checks.",
                'occurred_at' => now(),
            ]);

            return [
                [
                    'event' => NotificationEvent::MonitorOperational,
                    'incident' => $incident,
                    'title' => "{$monitor->name} is operational",
                    'message' => "{$monitor->name} recovered and the incident was resolved.",
                ],
                [
                    'event' => NotificationEvent::IncidentResolved,
                    'incident' => $incident,
                    'title' => "Incident resolved: {$monitor->name}",
                    'message' => "The incident for {$monitor->name} has been resolved.",
                ],
            ];
        }

        if ($incident->status !== IncidentStatus::Recovering) {
            $incident->update(['status' => IncidentStatus::Recovering]);

            IncidentEvent::create([
                'incident_id' => $incident->id,
                'type' => 'recovering',
                'message' => "Monitor {$monitor->name} is responding again; awaiting the recovery threshold.",
                'occurred_at' => now(),
            ]);

            return [
                [
                    'event' => NotificationEvent::MonitorRecovering,
                    'incident' => $incident,
                    'title' => "{$monitor->name} is recovering",
                    'message' => "{$monitor->name} is responding again. Recovery is being confirmed.",
                ],
            ];
        }

        return [];
    }

    private function isUniqueViolation(QueryException $exception): bool
    {
        return in_array($exception->getCode(), ['23505', '23000'], true)
            || str_contains(strtolower($exception->getMessage()), 'unique');
    }
}
