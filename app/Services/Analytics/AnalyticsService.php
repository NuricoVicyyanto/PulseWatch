<?php

namespace App\Services\Analytics;

use App\Models\Monitor;
use App\Models\MonitorResult;
use App\Models\Workspace;
use Carbon\CarbonImmutable;

class AnalyticsService
{
    public function overview(Workspace $workspace, int $days = 30): array
    {
        $from = now()->subDays($days);

        $monitors = $workspace->monitors()->count();

        $incidents = $workspace->incidents()
            ->whereNull('resolved_at')
            ->count();

        $results = MonitorResult::query()
            ->where('workspace_id', $workspace->id)
            ->where('checked_at', '>=', $from)
            ->selectRaw("count(*) as total, sum(case when status in ('operational','recovering') then 1 else 0 end) as up, avg(response_time_ms) as avg_ms")
            ->first();

        $total = (int) ($results->total ?? 0);
        $up = (int) ($results->up ?? 0);

        return [
            'monitors' => $monitors,
            'operational' => $workspace->monitors()->where('status', 'operational')->count(),
            'down' => $workspace->monitors()->where('status', 'down')->count(),
            'paused' => $workspace->monitors()->where('status', 'paused')->count(),
            'incidents' => $incidents,
            'uptime' => $total > 0 ? round(($up / $total) * 100, 2) : null,
            'avg_response_ms' => $results && $results->avg_ms !== null ? round((float) $results->avg_ms) : null,
            'checks' => $total,
            'range_days' => $days,
        ];
    }

    /**
     * @return array<int, array{date: string, uptime: float|null, checks: int, avg_response_ms: int|null}>
     */
    public function series(Workspace $workspace, int $days = 30): array
    {
        $from = now()->subDays($days)->startOfDay();

        $rows = MonitorResult::query()
            ->where('workspace_id', $workspace->id)
            ->where('checked_at', '>=', $from)
            ->selectRaw("date_trunc('day', checked_at) as bucket, count(*) as total, sum(case when status in ('operational','recovering') then 1 else 0 end) as up, avg(response_time_ms) as avg_ms")
            ->groupBy('bucket')
            ->orderBy('bucket')
            ->get();

        $byDate = $rows->mapWithKeys(fn ($row): array => [
            CarbonImmutable::parse($row->bucket)->toDateString() => $row,
        ]);

        $series = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i)->toDateString();
            $row = $byDate->get($date);
            $total = (int) ($row->total ?? 0);
            $up = (int) ($row->up ?? 0);

            $series[] = [
                'date' => $date,
                'uptime' => $total > 0 ? round(($up / $total) * 100, 2) : null,
                'checks' => $total,
                'avg_response_ms' => $row && $row->avg_ms !== null ? round((float) $row->avg_ms) : null,
            ];
        }

        return $series;
    }

    /**
     * @return array<int, array{id: string, name: string, status: string, uptime: float|null, avg_response_ms: int|null, checks: int}>
     */
    public function monitorBreakdown(Workspace $workspace, int $days = 30): array
    {
        $from = now()->subDays($days);

        $stats = MonitorResult::query()
            ->where('workspace_id', $workspace->id)
            ->where('checked_at', '>=', $from)
            ->selectRaw("monitor_id, count(*) as total, sum(case when status in ('operational','recovering') then 1 else 0 end) as up, avg(response_time_ms) as avg_ms")
            ->groupBy('monitor_id')
            ->get()
            ->keyBy('monitor_id');

        return $workspace->monitors()
            ->orderBy('name')
            ->get()
            ->map(function (Monitor $monitor) use ($stats): array {
                $row = $stats->get($monitor->id);
                $total = (int) ($row->total ?? 0);
                $up = (int) ($row->up ?? 0);

                return [
                    'id' => $monitor->id,
                    'name' => $monitor->name,
                    'status' => $monitor->status->value,
                    'uptime' => $total > 0 ? round(($up / $total) * 100, 2) : null,
                    'avg_response_ms' => $row && $row->avg_ms !== null ? round((float) $row->avg_ms) : null,
                    'checks' => $total,
                ];
            })
            ->all();
    }

    /**
     * @return array<int, array{date: string, count: int}>
     */
    public function incidentFrequency(Workspace $workspace, int $days = 30): array
    {
        $rows = $workspace->incidents()
            ->where('started_at', '>=', now()->subDays($days))
            ->selectRaw("date_trunc('day', started_at) as bucket, count(*) as total")
            ->groupBy('bucket')
            ->orderBy('bucket')
            ->get()
            ->keyBy(fn ($row): string => CarbonImmutable::parse($row->bucket)->toDateString());

        $series = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i)->toDateString();
            $series[] = ['date' => $date, 'count' => (int) ($rows->get($date)->total ?? 0)];
        }

        return $series;
    }
}
