<?php

namespace App\Policies;

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;

class WorkspacePolicy
{
    public function view(User $user, Workspace $workspace): bool
    {
        return $user->belongsToWorkspace($workspace);
    }

    public function update(User $user, Workspace $workspace): bool
    {
        return $this->role($user, $workspace)?->atLeast(WorkspaceRole::Admin) ?? false;
    }

    public function delete(User $user, Workspace $workspace): bool
    {
        return $workspace->owner_id === $user->id;
    }

    public function manageMembers(User $user, Workspace $workspace): bool
    {
        return $this->role($user, $workspace)?->canManageMembers() ?? false;
    }

    public function manageMonitors(User $user, Workspace $workspace): bool
    {
        return $this->role($user, $workspace)?->canManageMonitors() ?? false;
    }

    public function manageStatusPages(User $user, Workspace $workspace): bool
    {
        return $this->role($user, $workspace)?->canManageMonitors() ?? false;
    }

    public function manageNotifications(User $user, Workspace $workspace): bool
    {
        return $this->role($user, $workspace)?->atLeast(WorkspaceRole::Admin) ?? false;
    }

    public function manageBilling(User $user, Workspace $workspace): bool
    {
        return $workspace->owner_id === $user->id;
    }

    public function viewAuditLogs(User $user, Workspace $workspace): bool
    {
        return $this->role($user, $workspace)?->atLeast(WorkspaceRole::Admin) ?? false;
    }

    private function role(User $user, Workspace $workspace): ?WorkspaceRole
    {
        return $user->roleIn($workspace);
    }
}
