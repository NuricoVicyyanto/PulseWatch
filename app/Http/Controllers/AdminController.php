<?php

namespace App\Http\Controllers;

use App\Models\Incident;
use App\Models\Monitor;
use App\Models\MonitorResult;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Index', [
            'stats' => [
                'users' => User::query()->count(),
                'workspaces' => Workspace::query()->count(),
                'monitors' => Monitor::query()->count(),
                'results' => MonitorResult::query()->count(),
                'active_incidents' => Incident::query()->whereNull('resolved_at')->count(),
            ],
            'users' => User::query()
                ->withCount('memberships')
                ->latest()
                ->limit(50)
                ->get()
                ->map(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'is_admin' => (bool) $user->is_admin,
                    'email_verified' => $user->email_verified_at !== null,
                    'memberships_count' => $user->memberships_count,
                    'created_at' => $user->created_at?->toIso8601String(),
                ]),
            'workspaces' => Workspace::query()
                ->with('owner:id,name')
                ->withCount(['monitors', 'members'])
                ->latest()
                ->limit(50)
                ->get()
                ->map(fn (Workspace $workspace): array => [
                    'id' => $workspace->id,
                    'name' => $workspace->name,
                    'slug' => $workspace->slug,
                    'owner' => $workspace->owner?->name,
                    'monitors_count' => $workspace->monitors_count,
                    'members_count' => $workspace->members_count,
                    'created_at' => $workspace->created_at?->toIso8601String(),
                ]),
        ]);
    }

    public function toggleAdmin(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'You cannot change your own administrator access.');
        }

        $user->update(['is_admin' => ! $user->is_admin]);

        return back()->with('success', $user->is_admin
            ? "{$user->name} is now a system administrator."
            : "{$user->name} is no longer a system administrator.");
    }
}
