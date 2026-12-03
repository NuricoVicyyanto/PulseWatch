<?php

namespace Tests\Feature;

use App\Enums\WorkspaceRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithWorkspaces;
use Tests\TestCase;

class WorkspaceAuthorizationTest extends TestCase
{
    use InteractsWithWorkspaces, RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $workspace = $this->makeWorkspace();

        $this->get("/workspaces/{$workspace->slug}")->assertRedirect('/login');
    }

    public function test_non_members_cannot_access_a_workspace(): void
    {
        $workspace = $this->makeWorkspace();
        $outsider = User::factory()->create();

        $this->actingAs($outsider)
            ->get("/workspaces/{$workspace->slug}")
            ->assertForbidden();
    }

    public function test_viewers_cannot_create_monitors(): void
    {
        $workspace = $this->makeWorkspace();
        $viewer = $this->addMember($workspace, WorkspaceRole::Viewer);

        $this->actingAs($viewer)
            ->post("/workspaces/{$workspace->slug}/monitors", [
                'name' => 'Blocked',
                'type' => 'website',
                'url' => 'https://93.184.216.34',
                'method' => 'GET',
                'expected_status' => 200,
                'timeout_seconds' => 30,
                'interval_minutes' => 5,
                'failure_threshold' => 3,
                'recovery_threshold' => 2,
                'is_enabled' => true,
            ])
            ->assertForbidden();
    }

    public function test_admins_cannot_demote_the_owner(): void
    {
        $workspace = $this->makeWorkspace();
        $admin = $this->addMember($workspace, WorkspaceRole::Admin);

        $ownerMembership = $workspace->memberships()->where('user_id', $workspace->owner_id)->firstOrFail();

        $this->actingAs($admin)
            ->from("/workspaces/{$workspace->slug}/team")
            ->patch("/workspaces/{$workspace->slug}/team/members/{$ownerMembership->id}", ['role' => 'member'])
            ->assertSessionHasErrors('role');

        $this->assertSame(WorkspaceRole::Owner, $ownerMembership->fresh()->role);
        $this->assertSame($workspace->owner_id, $workspace->fresh()->owner_id);
    }

    public function test_admins_cannot_remove_the_owner(): void
    {
        $workspace = $this->makeWorkspace();
        $admin = $this->addMember($workspace, WorkspaceRole::Admin);

        $ownerMembership = $workspace->memberships()->where('user_id', $workspace->owner_id)->firstOrFail();

        $this->actingAs($admin)
            ->from("/workspaces/{$workspace->slug}/team")
            ->delete("/workspaces/{$workspace->slug}/team/members/{$ownerMembership->id}")
            ->assertSessionHasErrors('member');

        $this->assertDatabaseHas('workspace_members', ['id' => $ownerMembership->id]);
    }

    public function test_owner_can_change_a_member_role(): void
    {
        $workspace = $this->makeWorkspace();
        $member = $this->addMember($workspace, WorkspaceRole::Member);
        $membership = $workspace->memberships()->where('user_id', $member->id)->firstOrFail();

        $this->actingAs($workspace->owner)
            ->patch("/workspaces/{$workspace->slug}/team/members/{$membership->id}", ['role' => 'admin'])
            ->assertSessionHasNoErrors();

        $this->assertSame(WorkspaceRole::Admin, $membership->fresh()->role);
    }

    public function test_members_cannot_manage_team_members(): void
    {
        $workspace = $this->makeWorkspace();
        $member = $this->addMember($workspace, WorkspaceRole::Member);

        $this->actingAs($member)
            ->post("/workspaces/{$workspace->slug}/team/invitations", [
                'email' => 'new@example.com',
                'role' => 'viewer',
            ])
            ->assertForbidden();
    }
}
