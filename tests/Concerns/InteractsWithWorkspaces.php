<?php

namespace Tests\Concerns;

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use App\Services\Workspaces\WorkspaceService;

trait InteractsWithWorkspaces
{
    protected function makeWorkspace(?User $owner = null, string $name = 'Acme Cloud'): Workspace
    {
        $owner ??= User::factory()->create();

        return app(WorkspaceService::class)->create($owner, $name);
    }

    protected function addMember(Workspace $workspace, WorkspaceRole $role, ?User $user = null): User
    {
        $user ??= User::factory()->create();

        WorkspaceMember::create([
            'workspace_id' => $workspace->id,
            'user_id' => $user->id,
            'role' => $role,
            'joined_at' => now(),
        ]);

        return $user;
    }

    protected function ownerOf(Workspace $workspace): User
    {
        return $workspace->owner;
    }
}
