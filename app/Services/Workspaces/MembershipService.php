<?php

namespace App\Services\Workspaces;

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MembershipService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function changeRole(User $actor, Workspace $workspace, WorkspaceMember $member, WorkspaceRole $role): void
    {
        $actorRole = $actor->roleIn($workspace);

        if (! $actorRole?->canManageMembers()) {
            abort(403);
        }

        if ($member->user_id === $workspace->owner_id) {
            throw ValidationException::withMessages(['role' => 'The workspace owner cannot be demoted.']);
        }

        if ($role === WorkspaceRole::Owner) {
            throw ValidationException::withMessages(['role' => 'Use ownership transfer to change the owner.']);
        }

        if (! in_array($role, $actorRole->assignableRoles(), true)) {
            throw ValidationException::withMessages(['role' => 'You cannot assign that role.']);
        }

        if ($actorRole === WorkspaceRole::Admin && $member->role === WorkspaceRole::Admin) {
            throw ValidationException::withMessages(['role' => 'Only the owner can change another admin.']);
        }

        $previous = $member->role;
        $member->update(['role' => $role]);

        $this->audit->log('workspace.role_changed', $workspace, $member, [
            'from' => $previous->value,
            'to' => $role->value,
        ], $actor);
    }

    public function remove(User $actor, Workspace $workspace, WorkspaceMember $member): void
    {
        $actorRole = $actor->roleIn($workspace);

        if (! $actorRole?->canManageMembers() && $actor->id !== $member->user_id) {
            abort(403);
        }

        if ($member->user_id === $workspace->owner_id) {
            throw ValidationException::withMessages(['member' => 'The workspace owner cannot be removed.']);
        }

        if ($actorRole === WorkspaceRole::Admin && $member->role === WorkspaceRole::Admin && $actor->id !== $member->user_id) {
            throw ValidationException::withMessages(['member' => 'Only the owner can remove another admin.']);
        }

        DB::transaction(function () use ($member, $workspace, $actor): void {
            $member->delete();

            $this->audit->log('workspace.member_removed', $workspace, $member, [
                'user_id' => $member->user_id,
            ], $actor);
        });
    }

    public function transferOwnership(User $actor, Workspace $workspace, WorkspaceMember $member): void
    {
        if ($workspace->owner_id !== $actor->id) {
            abort(403);
        }

        if ($member->workspace_id !== $workspace->id) {
            abort(404);
        }

        DB::transaction(function () use ($workspace, $member, $actor): void {
            $previousOwnerMember = WorkspaceMember::query()
                ->where('workspace_id', $workspace->id)
                ->where('user_id', $workspace->owner_id)
                ->first();

            $workspace->update(['owner_id' => $member->user_id]);

            $member->update(['role' => WorkspaceRole::Owner]);

            $previousOwnerMember?->update(['role' => WorkspaceRole::Admin]);

            $this->audit->log('workspace.ownership_transferred', $workspace, $member, [
                'to_user_id' => $member->user_id,
            ], $actor);
        });
    }
}
