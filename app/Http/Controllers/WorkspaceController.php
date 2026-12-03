<?php

namespace App\Http\Controllers;

use App\Models\Workspace;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WorkspaceController extends Controller
{
    public function create(Request $request): Response
    {
        return Inertia::render('Workspaces/Create', [
            'hasWorkspaces' => $request->user()->workspaces()->exists(),
        ]);
    }

    public function store(Request $request, WorkspaceService $workspaces): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
        ]);

        $workspace = $workspaces->create($request->user(), $validated['name']);

        return redirect()->route('dashboard', ['workspace' => $workspace->slug])
            ->with('success', 'Workspace created.');
    }

    public function update(Request $request, Workspace $workspace, WorkspaceService $workspaces): RedirectResponse
    {
        $this->authorize('update', $workspace);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
        ]);

        $workspaces->update($workspace, $validated['name']);

        return back()->with('success', 'Workspace updated.');
    }

    public function destroy(Workspace $workspace): RedirectResponse
    {
        $this->authorize('delete', $workspace);

        $workspace->delete();

        return redirect()->route('dashboard')->with('success', 'Workspace deleted.');
    }
}
