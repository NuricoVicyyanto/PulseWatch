<?php

namespace App\Http\Controllers\Workspaces;

use App\Enums\WorkspaceRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Workspaces\InviteMemberRequest;
use App\Http\Requests\Workspaces\UpdateMemberRoleRequest;
use App\Models\Workspace;
use App\Models\WorkspaceInvitation;
use App\Models\WorkspaceMember;
use App\Services\Workspaces\InvitationService;
use App\Services\Workspaces\MembershipService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class TeamController extends Controller
{
    public function index(Workspace $workspace): Response
    {
        $this->authorize('view', $workspace);

        $members = $workspace->members()
            ->orderByRaw("CASE WHEN workspace_members.role = 'owner' THEN 0 WHEN workspace_members.role = 'admin' THEN 1 ELSE 2 END")
            ->get()
            ->map(fn ($user): array => [
                'membership_id' => $user->pivot->id,
                'user_id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->pivot->role,
                'joined_at' => $user->pivot->joined_at,
            ]);

        $invitations = $workspace->invitations()
            ->whereNull('accepted_at')
            ->where('expires_at', '>', now())
            ->latest()
            ->get()
            ->map(fn ($invitation): array => [
                'id' => $invitation->id,
                'email' => $invitation->email,
                'role' => $invitation->role->value,
                'expires_at' => $invitation->expires_at,
            ]);

        return Inertia::render('Team/Index', [
            'members' => $members,
            'invitations' => $invitations,
            'ownerId' => $workspace->owner_id,
            'canManage' => request()->user()->can('manageMembers', $workspace),
            'isOwner' => $workspace->owner_id === request()->user()->id,
        ]);
    }

    public function store(InviteMemberRequest $request, Workspace $workspace, InvitationService $invitations): RedirectResponse
    {
        $this->authorize('manageMembers', $workspace);

        $invitations->invite(
            $workspace,
            $request->user(),
            $request->string('email')->value(),
            WorkspaceRole::from($request->string('role')->value()),
        );

        return back()->with('success', 'Invitation sent.');
    }

    public function updateRole(
        UpdateMemberRoleRequest $request,
        Workspace $workspace,
        WorkspaceMember $member,
        MembershipService $memberships,
    ): RedirectResponse {
        $this->authorize('manageMembers', $workspace);
        abort_unless($member->workspace_id === $workspace->id, 404);

        $memberships->changeRole(
            $request->user(),
            $workspace,
            $member,
            WorkspaceRole::from($request->string('role')->value()),
        );

        return back()->with('success', 'Member role updated.');
    }

    public function destroy(
        Workspace $workspace,
        WorkspaceMember $member,
        MembershipService $memberships,
    ): RedirectResponse {
        $this->authorize('view', $workspace);

        abort_unless($member->workspace_id === $workspace->id, 404);

        $memberships->remove(request()->user(), $workspace, $member);

        return back()->with('success', 'Member removed.');
    }

    public function revoke(Workspace $workspace, WorkspaceInvitation $invitation, InvitationService $invitations): RedirectResponse
    {
        $this->authorize('manageMembers', $workspace);
        abort_unless($invitation->workspace_id === $workspace->id, 404);

        $invitations->revoke($workspace, $invitation);

        return back()->with('success', 'Invitation revoked.');
    }

    public function transfer(
        Workspace $workspace,
        WorkspaceMember $member,
        MembershipService $memberships,
    ): RedirectResponse {
        $this->authorize('delete', $workspace);

        $memberships->transferOwnership(request()->user(), $workspace, $member);

        return back()->with('success', 'Ownership transferred.');
    }
}
