<?php

namespace App\Http\Controllers\Workspaces;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\Workspace;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AgentController extends Controller
{
    public function index(Workspace $workspace): Response
    {
        $this->authorize('view', $workspace);

        $agents = $workspace->agents()
            ->withCount('monitors')
            ->latest()
            ->get()
            ->map(fn (Agent $agent): array => [
                'id' => $agent->id,
                'name' => $agent->name,
                'is_online' => $agent->isOnline(),
                'last_seen_at' => $agent->last_seen_at?->toIso8601String(),
                'last_ip' => $agent->last_ip,
                'monitors_count' => $agent->monitors_count,
                'created_at' => $agent->created_at?->toIso8601String(),
            ]);

        return Inertia::render('Agents/Index', [
            'agents' => $agents,
            'canManage' => request()->user()->can('manageNotifications', $workspace),
            'serverUrl' => rtrim((string) config('app.url'), '/'),
        ]);
    }

    public function store(Request $request, Workspace $workspace, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('manageNotifications', $workspace);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
        ]);

        [$plain, $hash] = Agent::newToken();

        $agent = $workspace->agents()->create([
            'name' => $validated['name'],
            'token_hash' => $hash,
            'created_by' => $request->user()->id,
        ]);

        $audit->log('agent.created', $workspace, $agent, ['name' => $agent->name]);

        return back()
            ->with('success', 'Agent created. Copy the token now.')
            ->with('agent_token', $plain);
    }

    public function rotate(Workspace $workspace, Agent $agent, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('manageNotifications', $workspace);
        abort_unless($agent->workspace_id === $workspace->id, 404);

        [$plain, $hash] = Agent::newToken();
        $agent->update(['token_hash' => $hash]);

        $audit->log('agent.token_rotated', $workspace, $agent, ['name' => $agent->name]);

        return back()
            ->with('success', 'Token rotated. The old token no longer works.')
            ->with('agent_token', $plain);
    }

    public function destroy(Workspace $workspace, Agent $agent, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('manageNotifications', $workspace);
        abort_unless($agent->workspace_id === $workspace->id, 404);

        $audit->log('agent.deleted', $workspace, $agent, ['name' => $agent->name]);
        $agent->delete();

        return back()->with('success', 'Agent removed. Its monitors will run from the cloud again.');
    }
}
