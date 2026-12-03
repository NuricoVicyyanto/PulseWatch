<?php

namespace App\Http\Controllers\Workspaces;

use App\Http\Controllers\Controller;
use App\Models\Workspace;
use App\Services\Audit\AuditLogger;
use App\Services\Billing\PlanLimitService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function edit(Workspace $workspace, PlanLimitService $limits): Response
    {
        $this->authorize('view', $workspace);

        $summary = $limits->summary($workspace);
        $user = request()->user();

        return Inertia::render('Settings/Index', [
            'workspace' => [
                'id' => $workspace->id,
                'name' => $workspace->name,
                'slug' => $workspace->slug,
                'created_at' => $workspace->created_at?->toIso8601String(),
                'plan' => $summary['plan']->name,
                'monitors_used' => $summary['monitors_used'],
                'monitors_limit' => $summary['monitors_limit'],
            ],
            'profile' => [
                'name' => $user->name,
                'email' => $user->email,
                'email_verified' => $user->hasVerifiedEmail(),
            ],
            'role' => $user->roleIn($workspace)?->value,
            'canManage' => $user->can('update', $workspace),
            'canAudit' => $user->can('viewAuditLogs', $workspace),
        ]);
    }

    public function updateWorkspace(Request $request, Workspace $workspace, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('update', $workspace);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
        ]);

        $workspace->update(['name' => $validated['name']]);

        $audit->log('workspace.updated', $workspace, $workspace, ['name' => $workspace->name]);

        return back()->with('success', 'Workspace settings saved.');
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ]);

        $emailChanged = strtolower($validated['email']) !== strtolower($user->email);

        $user->fill($validated);

        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }

        return back()->with('success', $emailChanged
            ? 'Profile updated. Verify your new email address to continue.'
            : 'Profile updated.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', 'Password updated.');
    }

    public function destroyWorkspace(Workspace $workspace, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('delete', $workspace);

        $audit->log('workspace.deleted', $workspace, $workspace, ['name' => $workspace->name]);
        $workspace->delete();

        return redirect()->route('dashboard')->with('success', 'Workspace deleted.');
    }
}
