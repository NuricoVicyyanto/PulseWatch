<?php

namespace Tests\Feature;

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\WorkspaceInvitation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithWorkspaces;
use Tests\TestCase;

class TeamInvitationTest extends TestCase
{
    use InteractsWithWorkspaces, RefreshDatabase;

    public function test_owner_can_invite_and_the_invited_user_can_accept(): void
    {
        $workspace = $this->makeWorkspace();

        $this->actingAs($workspace->owner)
            ->post("/workspaces/{$workspace->slug}/team/invitations", [
                'email' => 'viewer@example.com',
                'role' => 'viewer',
            ])
            ->assertSessionHasNoErrors();

        $invitation = WorkspaceInvitation::query()->firstOrFail();

        $invited = User::factory()->create(['email' => 'viewer@example.com']);

        $this->actingAs($invited)
            ->get("/invitations/{$invitation->token}")
            ->assertRedirect("/workspaces/{$workspace->slug}");

        $this->assertDatabaseHas('workspace_members', [
            'workspace_id' => $workspace->id,
            'user_id' => $invited->id,
            'role' => 'viewer',
        ]);
        $this->assertNotNull($invitation->fresh()->accepted_at);
    }

    public function test_invitation_cannot_be_accepted_by_a_different_email(): void
    {
        $workspace = $this->makeWorkspace();

        $this->actingAs($workspace->owner)->post("/workspaces/{$workspace->slug}/team/invitations", [
            'email' => 'intended@example.com',
            'role' => 'member',
        ]);

        $invitation = WorkspaceInvitation::query()->firstOrFail();
        $wrongUser = User::factory()->create(['email' => 'someone-else@example.com']);

        $this->actingAs($wrongUser)
            ->get("/invitations/{$invitation->token}")
            ->assertRedirect('/')
            ->assertSessionHasErrors('invitation');

        $this->assertDatabaseMissing('workspace_members', [
            'workspace_id' => $workspace->id,
            'user_id' => $wrongUser->id,
        ]);
    }

    public function test_expired_invitations_are_rejected(): void
    {
        $workspace = $this->makeWorkspace();

        $this->actingAs($workspace->owner)->post("/workspaces/{$workspace->slug}/team/invitations", [
            'email' => 'late@example.com',
            'role' => 'member',
        ]);

        $invitation = WorkspaceInvitation::query()->firstOrFail();
        $invitation->update(['expires_at' => now()->subDay()]);

        $user = User::factory()->create(['email' => 'late@example.com']);

        $this->actingAs($user)
            ->get("/invitations/{$invitation->token}")
            ->assertSessionHasErrors('invitation');
    }

    public function test_duplicate_invitations_cannot_target_an_existing_member(): void
    {
        $workspace = $this->makeWorkspace();
        $member = $this->addMember($workspace, WorkspaceRole::Member);

        $this->actingAs($workspace->owner)
            ->post("/workspaces/{$workspace->slug}/team/invitations", [
                'email' => $member->email,
                'role' => 'viewer',
            ])
            ->assertSessionHasErrors('email');
    }
}
