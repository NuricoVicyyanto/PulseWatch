<?php

namespace App\Http\Controllers\Workspaces;

use App\Http\Controllers\Controller;
use App\Http\Requests\Workspaces\MaintenanceWindowRequest;
use App\Models\MaintenanceWindow;
use App\Models\Monitor;
use App\Models\Workspace;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;

class MaintenanceWindowController extends Controller
{
    public function store(
        MaintenanceWindowRequest $request,
        Workspace $workspace,
        Monitor $monitor,
        AuditLogger $audit,
    ): RedirectResponse {
        $this->authorize('update', $monitor);
        abort_unless($monitor->workspace_id === $workspace->id, 404);

        $window = $monitor->maintenanceWindows()->create([
            ...$request->validated(),
            'workspace_id' => $workspace->id,
            'created_by' => $request->user()->id,
        ]);

        $audit->log('maintenance.created', $workspace, $window, ['title' => $window->title]);

        return back()->with('success', 'Maintenance window scheduled.');
    }

    public function destroy(
        Workspace $workspace,
        Monitor $monitor,
        MaintenanceWindow $maintenanceWindow,
        AuditLogger $audit,
    ): RedirectResponse {
        $this->authorize('update', $monitor);
        abort_unless($monitor->workspace_id === $workspace->id, 404);
        abort_unless($maintenanceWindow->monitor_id === $monitor->id, 404);

        $audit->log('maintenance.deleted', $workspace, $maintenanceWindow, ['title' => $maintenanceWindow->title]);
        $maintenanceWindow->delete();

        return back()->with('success', 'Maintenance window removed.');
    }
}
