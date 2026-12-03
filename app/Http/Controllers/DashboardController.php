<?php

namespace App\Http\Controllers;

use App\Models\MonitorResult;
use App\Models\Workspace;
use App\Services\Analytics\AnalyticsService;
use App\Services\System\HealthCheckService;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Workspace $workspace, AnalyticsService $analytics, HealthCheckService $health): Response
    {
        $this->authorize('view', $workspace);

        $recentResults = MonitorResult::query()
            ->with('monitor:id,name')
            ->where('workspace_id', $workspace->id)
            ->orderByDesc('checked_at')
            ->limit(10)
            ->get()
            ->map(fn (MonitorResult $result): array => [
                'id' => $result->id,
                'monitor_id' => $result->monitor_id,
                'monitor_name' => $result->monitor?->name,
                'status' => $result->status->value,
                'status_code' => $result->status_code,
                'response_time_ms' => $result->response_time_ms,
                'checked_at' => $result->checked_at->toIso8601String(),
            ]);

        $activeIncidents = $workspace->incidents()
            ->with('monitor:id,name')
            ->whereNull('resolved_at')
            ->latest('started_at')
            ->limit(5)
            ->get()
            ->map(fn ($incident): array => [
                'id' => $incident->id,
                'monitor_name' => $incident->monitor?->name,
                'status' => $incident->status->value,
                'started_at' => $incident->started_at->toIso8601String(),
                'duration' => $incident->durationLabel(),
            ]);

        return Inertia::render('Dashboard/Overview', [
            'health' => $health->run(),
            'stats' => $analytics->overview($workspace, 30),
            'recentResults' => $recentResults,
            'activeIncidents' => $activeIncidents,
            'series' => $analytics->series($workspace, 14),
            'onboarding' => [
                'has_monitors' => $workspace->monitors()->exists(),
                'has_alerts' => $workspace->notificationChannels()->where('is_enabled', true)->exists(),
                'has_status_page' => $workspace->statusPages()->exists(),
            ],
            'workspace' => [
                'name' => $workspace->name,
                'slug' => $workspace->slug,
            ],
        ]);
    }
}
