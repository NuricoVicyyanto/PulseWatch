<?php

namespace App\Http\Controllers\Workspaces;

use App\Enums\MonitorStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Workspaces\StoreMonitorRequest;
use App\Http\Requests\Workspaces\UpdateMonitorRequest;
use App\Jobs\CheckMonitor;
use App\Models\Monitor;
use App\Models\MonitorResult;
use App\Models\Workspace;
use App\Services\Audit\AuditLogger;
use App\Services\Billing\PlanLimitService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MonitorController extends Controller
{
    public function index(Workspace $workspace, Request $request): Response
    {
        $this->authorize('view', $workspace);

        $search = trim((string) $request->query('search'));
        $status = (string) $request->query('status');

        $monitors = $workspace->monitors()
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('url', 'like', "%{$search}%");
            }))
            ->when($status !== '' && $status !== 'all', fn ($query) => $query->where('status', $status))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        $stats = MonitorResult::query()
            ->where('workspace_id', $workspace->id)
            ->where('checked_at', '>=', now()->subDays(30))
            ->selectRaw("monitor_id, count(*) as total, sum(case when status in ('operational','recovering') then 1 else 0 end) as up, avg(response_time_ms) as avg_ms")
            ->groupBy('monitor_id')
            ->get()
            ->keyBy('monitor_id');

        $monitors->through(function (Monitor $monitor) use ($stats): array {
            $stat = $stats->get($monitor->id);
            $uptime = $stat && $stat->total > 0 ? round(((int) $stat->up / (int) $stat->total) * 100, 2) : null;

            return [
                'id' => $monitor->id,
                'name' => $monitor->name,
                'type' => $monitor->type->value,
                'url' => $monitor->url,
                'method' => $monitor->method,
                'status' => $monitor->status->value,
                'is_enabled' => $monitor->is_enabled,
                'interval_minutes' => $monitor->interval_minutes,
                'last_checked_at' => $monitor->last_checked_at?->toIso8601String(),
                'response_time_ms' => $stat && $stat->avg_ms !== null ? round((float) $stat->avg_ms) : null,
                'uptime' => $uptime,
                'avg_response_ms' => $stat ? round((float) $stat->avg_ms) : null,
                'ssl_expires_at' => $monitor->ssl_expires_at?->toIso8601String(),
            ];
        });

        $counts = $workspace->monitors()
            ->selectRaw("count(*) as total, sum(case when status = 'operational' then 1 else 0 end) as operational, sum(case when status = 'down' then 1 else 0 end) as down, sum(case when status = 'paused' then 1 else 0 end) as paused, sum(case when status = 'maintenance' then 1 else 0 end) as maintenance")
            ->first();

        return Inertia::render('Monitors/Index', [
            'monitors' => $monitors,
            'filters' => ['search' => $search, 'status' => $status ?: 'all'],
            'counts' => [
                'total' => (int) ($counts->total ?? 0),
                'operational' => (int) ($counts->operational ?? 0),
                'down' => (int) ($counts->down ?? 0),
                'paused' => (int) ($counts->paused ?? 0),
                'maintenance' => (int) ($counts->maintenance ?? 0),
            ],
            'canManage' => $request->user()->can('manageMonitors', $workspace),
        ]);
    }

    public function create(Workspace $workspace, PlanLimitService $limits): Response
    {
        $this->authorize('manageMonitors', $workspace);

        $plan = $limits->planFor($workspace);

        return Inertia::render('Monitors/Create', [
            'minInterval' => $plan->min_interval_minutes,
            'monitorLimit' => $plan->max_monitors,
            'monitorsUsed' => $workspace->monitors()->count(),
            'agents' => $this->agentOptions($workspace),
        ]);
    }

    public function store(StoreMonitorRequest $request, Workspace $workspace, AuditLogger $audit): RedirectResponse
    {
        $monitor = $workspace->monitors()->create([
            ...$request->monitorData(),
            'created_by' => $request->user()->id,
            'status' => MonitorStatus::Operational,
            'next_check_at' => now(),
        ]);

        $audit->log('monitor.created', $workspace, $monitor, ['name' => $monitor->name]);

        return redirect()->route('monitors.show', ['workspace' => $workspace->slug, 'monitor' => $monitor->id])
            ->with('success', 'Monitor created. The first check will run shortly.');
    }

    public function show(Workspace $workspace, Monitor $monitor): Response
    {
        $this->authorize('view', $workspace);
        abort_unless($monitor->workspace_id === $workspace->id, 404);

        $results = $monitor->results()
            ->orderByDesc('checked_at')
            ->paginate(30)
            ->withQueryString()
            ->through(fn (MonitorResult $result): array => [
                'id' => $result->id,
                'status' => $result->status->value,
                'status_code' => $result->status_code,
                'response_time_ms' => $result->response_time_ms,
                'error_type' => $result->error_type,
                'error_message' => $result->error_message,
                'checked_at' => $result->checked_at->toIso8601String(),
            ]);

        $maintenanceWindows = $monitor->maintenanceWindows()
            ->orderByDesc('starts_at')
            ->limit(20)
            ->get()
            ->map(fn ($window): array => [
                'id' => $window->id,
                'title' => $window->title,
                'starts_at' => $window->starts_at->toIso8601String(),
                'ends_at' => $window->ends_at->toIso8601String(),
                'is_active' => $window->starts_at->isPast() && $window->ends_at->isFuture(),
            ]);

        $incidents = $monitor->incidents()
            ->latest('started_at')
            ->limit(10)
            ->get()
            ->map(fn ($incident): array => [
                'id' => $incident->id,
                'status' => $incident->status->value,
                'started_at' => $incident->started_at->toIso8601String(),
                'resolved_at' => $incident->resolved_at?->toIso8601String(),
                'duration' => $incident->durationLabel(),
            ]);

        $request = request();

        return Inertia::render('Monitors/Show', [
            'monitor' => [
                'id' => $monitor->id,
                'name' => $monitor->name,
                'type' => $monitor->type->value,
                'url' => $monitor->url,
                'method' => $monitor->method,
                'status' => $monitor->status->value,
                'is_enabled' => $monitor->is_enabled,
                'expected_status' => $monitor->expected_status,
                'expected_content' => $monitor->expected_content,
                'interval_minutes' => $monitor->interval_minutes,
                'timeout_seconds' => $monitor->timeout_seconds,
                'failure_threshold' => $monitor->failure_threshold,
                'recovery_threshold' => $monitor->recovery_threshold,
                'last_checked_at' => $monitor->last_checked_at?->toIso8601String(),
                'next_check_at' => $monitor->next_check_at?->toIso8601String(),
                'ssl_expires_at' => $monitor->ssl_expires_at?->toIso8601String(),
                'ssl_issuer' => $monitor->ssl_issuer,
                'created_at' => $monitor->created_at?->toIso8601String(),
                'agent' => $monitor->agent?->name,
                'uptime' => [
                    'day' => $monitor->uptimePercentage(1),
                    'week' => $monitor->uptimePercentage(7),
                    'month' => $monitor->uptimePercentage(30),
                ],
            ],
            'results' => $results,
            'incidents' => $incidents,
            'maintenanceWindows' => $maintenanceWindows,
            'canManage' => $request->user()->can('update', $monitor),
        ]);
    }

    public function edit(Workspace $workspace, Monitor $monitor, PlanLimitService $limits): Response
    {
        $this->authorize('update', $monitor);
        abort_unless($monitor->workspace_id === $workspace->id, 404);

        $plan = $limits->planFor($workspace);

        return Inertia::render('Monitors/Edit', [
            'monitor' => [
                'id' => $monitor->id,
                'name' => $monitor->name,
                'type' => $monitor->type->value,
                'url' => $monitor->url,
                'method' => $monitor->method,
                'headers' => collect($monitor->headers ?? [])
                    ->map(fn ($value, $key): array => ['key' => $key, 'value' => $value])
                    ->values()
                    ->all(),
                'body' => $monitor->body,
                'expected_status' => $monitor->expected_status,
                'expected_content' => $monitor->expected_content,
                'timeout_seconds' => $monitor->timeout_seconds,
                'interval_minutes' => $monitor->interval_minutes,
                'failure_threshold' => $monitor->failure_threshold,
                'recovery_threshold' => $monitor->recovery_threshold,
                'is_enabled' => $monitor->is_enabled,
                'agent_id' => $monitor->agent_id,
            ],
            'minInterval' => $plan->min_interval_minutes,
            'agents' => $this->agentOptions($workspace),
        ]);
    }

    public function update(
        UpdateMonitorRequest $request,
        Workspace $workspace,
        Monitor $monitor,
        AuditLogger $audit,
    ): RedirectResponse {
        abort_unless($monitor->workspace_id === $workspace->id, 404);

        $data = $request->monitorData();
        $wasEnabled = $monitor->is_enabled;
        $urlChanged = $monitor->url !== $data['url'] || $monitor->method !== $data['method'];
        $agentChanged = $monitor->agent_id !== ($data['agent_id'] ?? null);

        if (! $data['is_enabled']) {
            $data['status'] = MonitorStatus::Paused;
            $data['next_check_at'] = null;
        } else {
            $data['status'] = $wasEnabled ? $monitor->status : MonitorStatus::Operational;
            $data['next_check_at'] = $urlChanged || $agentChanged || ! $wasEnabled ? now() : $monitor->next_check_at;
        }

        if ($urlChanged || $agentChanged) {
            $data['consecutive_failures'] = 0;
            $data['consecutive_successes'] = 0;
        }

        $monitor->update($data);

        $audit->log('monitor.updated', $workspace, $monitor, ['name' => $monitor->name]);

        return redirect()->route('monitors.show', ['workspace' => $workspace->slug, 'monitor' => $monitor->id])
            ->with('success', 'Monitor updated.');
    }

    public function destroy(Workspace $workspace, Monitor $monitor, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('delete', $monitor);
        abort_unless($monitor->workspace_id === $workspace->id, 404);

        $monitor->delete();

        $audit->log('monitor.deleted', $workspace, $monitor, ['name' => $monitor->name]);

        return redirect()->route('monitors.index', ['workspace' => $workspace->slug])
            ->with('success', 'Monitor deleted.');
    }

    public function pause(Workspace $workspace, Monitor $monitor, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('update', $monitor);
        abort_unless($monitor->workspace_id === $workspace->id, 404);

        $monitor->update([
            'is_enabled' => false,
            'status' => MonitorStatus::Paused,
            'next_check_at' => null,
        ]);

        $audit->log('monitor.paused', $workspace, $monitor);

        return back()->with('success', 'Monitor paused.');
    }

    public function resume(Workspace $workspace, Monitor $monitor, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('update', $monitor);
        abort_unless($monitor->workspace_id === $workspace->id, 404);

        $monitor->update([
            'is_enabled' => true,
            'status' => MonitorStatus::Operational,
            'consecutive_failures' => 0,
            'consecutive_successes' => 0,
            'next_check_at' => now(),
        ]);

        $audit->log('monitor.resumed', $workspace, $monitor);

        return back()->with('success', 'Monitor resumed.');
    }

    public function run(Workspace $workspace, Monitor $monitor): RedirectResponse
    {
        $this->authorize('run', $monitor);
        abort_unless($monitor->workspace_id === $workspace->id, 404);

        if ($monitor->agent_id !== null) {
            $monitor->update(['next_check_at' => now()]);

            return back()->with('success', 'Check queued for the agent.');
        }

        CheckMonitor::dispatch($monitor->id);

        return back()->with('success', 'A check has been queued.');
    }

    /**
     * @return array<int, array{id: string, name: string, is_online: bool}>
     */
    private function agentOptions(Workspace $workspace): array
    {
        return $workspace->agents()
            ->orderBy('name')
            ->get()
            ->map(fn ($agent): array => [
                'id' => $agent->id,
                'name' => $agent->name,
                'is_online' => $agent->isOnline(),
            ])
            ->all();
    }
}
