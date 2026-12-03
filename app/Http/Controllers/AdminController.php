<?php

namespace App\Http\Controllers;

use App\Models\Incident;
use App\Models\Monitor;
use App\Models\MonitorResult;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Inertia\Inertia;
use Inertia\Response;

class AdminController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search'));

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
                ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                }))
                ->latest()
                ->limit(100)
                ->get()
                ->map(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'is_admin' => (bool) $user->is_admin,
                    'is_suspended' => (bool) $user->is_suspended,
                    'email_verified' => $user->email_verified_at !== null,
                    'memberships_count' => $user->memberships_count,
                    'created_at' => $user->created_at?->toIso8601String(),
                ]),
            'workspaces' => Workspace::query()
                ->with('owner:id,name')
                ->withCount(['monitors', 'members'])
                ->latest()
                ->limit(100)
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
            'search' => $search,
        ]);
    }

    public function toggleAdmin(Request $request, User $user, AuditLogger $audit): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'You cannot change your own administrator access.');
        }

        $user->update(['is_admin' => ! $user->is_admin]);

        $audit->log($user->is_admin ? 'admin.user_promoted' : 'admin.user_demoted', null, $user, [
            'email' => $user->email,
        ]);

        return back()->with('success', $user->is_admin
            ? "{$user->name} is now a system administrator."
            : "{$user->name} is no longer a system administrator.");
    }

    public function toggleSuspension(Request $request, User $user, AuditLogger $audit): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'You cannot suspend your own account.');
        }

        $user->update(['is_suspended' => ! $user->is_suspended]);

        $audit->log($user->is_suspended ? 'admin.user_suspended' : 'admin.user_activated', null, $user, [
            'email' => $user->email,
        ]);

        return back()->with('success', $user->is_suspended
            ? "{$user->name} has been suspended."
            : "{$user->name} has been activated.");
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        if ($user->is_suspended) {
            return back()->with('error', 'Activate the account before resetting its password.');
        }

        $status = Password::sendResetLink(['email' => $user->email]);

        if ($status !== Password::RESET_LINK_SENT) {
            return back()->with('error', 'The password reset email could not be sent.');
        }

        return back()->with('success', "Password reset link sent to {$user->email}.");
    }

    public function destroyUser(Request $request, User $user, AuditLogger $audit): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        if ($user->ownedWorkspaces()->exists()) {
            return back()->with('error', 'Delete or transfer the workspaces owned by this user first.');
        }

        $audit->log('admin.user_deleted', null, $user, ['email' => $user->email]);
        $user->delete();

        return back()->with('success', "{$user->name} has been deleted.");
    }

    public function destroyWorkspace(Workspace $workspace, AuditLogger $audit): RedirectResponse
    {
        $audit->log('admin.workspace_deleted', $workspace, $workspace, ['name' => $workspace->name]);
        $workspace->delete();

        return back()->with('success', "{$workspace->name} has been deleted.");
    }
}
