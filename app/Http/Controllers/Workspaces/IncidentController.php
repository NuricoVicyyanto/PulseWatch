<?php

namespace App\Http\Controllers\Workspaces;

use App\Http\Controllers\Controller;
use App\Models\Incident;
use App\Models\Workspace;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class IncidentController extends Controller
{
    public function index(Workspace $workspace, Request $request): Response
    {
        $this->authorize('view', $workspace);

        $status = (string) $request->query('status', 'all');

        $incidents = $workspace->incidents()
            ->with('monitor:id,name')
            ->when($status === 'active', fn ($query) => $query->whereNull('resolved_at'))
            ->when($status === 'resolved', fn ($query) => $query->whereNotNull('resolved_at'))
            ->latest('started_at')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Incident $incident): array => [
                'id' => $incident->id,
                'monitor_id' => $incident->monitor_id,
                'monitor_name' => $incident->monitor?->name,
                'status' => $incident->status->value,
                'severity' => $incident->severity->value,
                'started_at' => $incident->started_at->toIso8601String(),
                'resolved_at' => $incident->resolved_at?->toIso8601String(),
                'duration' => $incident->durationLabel(),
                'failure_count' => $incident->failure_count,
            ]);

        return Inertia::render('Incidents/Index', [
            'incidents' => $incidents,
            'filters' => ['status' => $status],
            'counts' => [
                'active' => $workspace->incidents()->whereNull('resolved_at')->count(),
                'resolved' => $workspace->incidents()->whereNotNull('resolved_at')->count(),
            ],
        ]);
    }

    public function show(Request $request, Workspace $workspace, Incident $incident): Response
    {
        $this->authorize('view', $incident);
        abort_unless($incident->workspace_id === $workspace->id, 404);

        $incident->load(['monitor:id,name,url,status', 'events']);

        return Inertia::render('Incidents/Show', [
            'incident' => [
                'id' => $incident->id,
                'status' => $incident->status->value,
                'severity' => $incident->severity->value,
                'started_at' => $incident->started_at->toIso8601String(),
                'resolved_at' => $incident->resolved_at?->toIso8601String(),
                'acknowledged_at' => $incident->acknowledged_at?->toIso8601String(),
                'duration' => $incident->durationLabel(),
                'failure_count' => $incident->failure_count,
                'last_error' => $incident->last_error,
                'monitor' => [
                    'id' => $incident->monitor->id,
                    'name' => $incident->monitor->name,
                    'url' => $incident->monitor->url,
                    'status' => $incident->monitor->status->value,
                ],
                'events' => $incident->events->map(fn ($event): array => [
                    'id' => $event->id,
                    'type' => $event->type,
                    'message' => $event->message,
                    'occurred_at' => $event->occurred_at->toIso8601String(),
                ]),
            ],
            'canAcknowledge' => $request->user()->can('acknowledge', $incident) && $incident->isActive(),
            'canComment' => $request->user()->can('acknowledge', $incident),
        ]);
    }

    public function acknowledge(Workspace $workspace, Incident $incident, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('acknowledge', $incident);
        abort_unless($incident->workspace_id === $workspace->id, 404);

        $incident->update([
            'acknowledged_at' => now(),
            'acknowledged_by' => request()->user()->id,
        ]);

        $audit->log('incident.acknowledged', $workspace, $incident);

        return back()->with('success', 'Incident acknowledged.');
    }

    public function storeNote(
        Request $request,
        Workspace $workspace,
        Incident $incident,
        AuditLogger $audit,
    ): RedirectResponse {
        $this->authorize('acknowledge', $incident);
        abort_unless($incident->workspace_id === $workspace->id, 404);

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $incident->events()->create([
            'type' => 'note',
            'message' => $validated['message'],
            'metadata' => [
                'user_id' => $request->user()->id,
                'user_name' => $request->user()->name,
            ],
            'occurred_at' => now(),
        ]);

        $audit->log('incident.note_added', $workspace, $incident);

        return back()->with('success', 'Note added.');
    }
}
