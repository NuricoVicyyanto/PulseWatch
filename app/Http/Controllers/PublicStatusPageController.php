<?php

namespace App\Http\Controllers;

use App\Enums\MonitorStatus;
use App\Models\Monitor;
use App\Models\StatusPage;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PublicStatusPageController extends Controller
{
    public function __invoke(Request $request, string $slug): Response
    {
        $statusPage = StatusPage::query()
            ->where('slug', $slug)
            ->where('is_public', true)
            ->firstOrFail();

        $monitors = $statusPage->monitors()
            ->get()
            ->map(fn (Monitor $monitor): array => [
                'id' => $monitor->id,
                'name' => $monitor->name,
                'status' => $monitor->status->value,
                'uptime' => $statusPage->show_uptime ? $monitor->uptimePercentage(90) : null,
                'last_checked_at' => $monitor->last_checked_at?->toIso8601String(),
            ]);

        $overall = $this->overallStatus($monitors->pluck('status')->all());

        $announcements = $statusPage->announcements()
            ->active()
            ->get()
            ->map(fn ($announcement): array => [
                'id' => $announcement->id,
                'title' => $announcement->title,
                'body' => $announcement->body,
                'type' => $announcement->type,
                'starts_at' => $announcement->starts_at?->toIso8601String(),
                'ends_at' => $announcement->ends_at?->toIso8601String(),
            ]);

        $monitorIds = $statusPage->monitors()->pluck('monitors.id');

        $incidents = $statusPage->show_incidents
            ? $statusPage->workspace->incidents()
                ->with('monitor:id,name')
                ->whereIn('monitor_id', $monitorIds)
                ->where('started_at', '>=', now()->subDays(30))
                ->latest('started_at')
                ->limit(20)
                ->get()
                ->map(fn ($incident): array => [
                    'id' => $incident->id,
                    'monitor_name' => $incident->monitor?->name,
                    'status' => $incident->status->value,
                    'started_at' => $incident->started_at->toIso8601String(),
                    'resolved_at' => $incident->resolved_at?->toIso8601String(),
                    'duration' => $incident->durationLabel(),
                ])
            : collect();

        return Inertia::render('StatusPages/Public', [
            'page' => [
                'name' => $statusPage->name,
                'description' => $statusPage->description,
                'show_uptime' => $statusPage->show_uptime,
                'show_incidents' => $statusPage->show_incidents,
            ],
            'overallStatus' => $overall,
            'monitors' => $monitors,
            'incidents' => $incidents,
            'announcements' => $announcements,
            'updatedAt' => now()->toIso8601String(),
        ]);
    }

    /**
     * @param  array<int, string>  $statuses
     */
    private function overallStatus(array $statuses): string
    {
        if (in_array(MonitorStatus::Down->value, $statuses, true)) {
            return 'down';
        }

        if (in_array(MonitorStatus::Degraded->value, $statuses, true)) {
            return 'degraded';
        }

        if ($statuses !== [] && count(array_unique($statuses)) === 1 && $statuses[0] === MonitorStatus::Maintenance->value) {
            return 'maintenance';
        }

        if ($statuses === []) {
            return 'operational';
        }

        return 'operational';
    }
}
