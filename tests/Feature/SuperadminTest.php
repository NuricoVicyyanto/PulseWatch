<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\InteractsWithWorkspaces;
use Tests\TestCase;

class SuperadminTest extends TestCase
{
    use InteractsWithWorkspaces, RefreshDatabase;

    private function superadmin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    public function test_superadmins_can_open_any_workspace(): void
    {
        $workspace = $this->makeWorkspace();
        $admin = $this->superadmin();

        $this->actingAs($admin)
            ->get("/workspaces/{$workspace->slug}")
            ->assertOk();
    }

    public function test_superadmin_can_suspend_and_activate_a_user(): void
    {
        $admin = $this->superadmin();
        $user = User::factory()->create();

        $this->actingAs($admin)
            ->patch("/admin/users/{$user->id}/suspend")
            ->assertSessionHasNoErrors();

        $this->assertTrue($user->fresh()->is_suspended);

        $this->actingAs($admin)
            ->patch("/admin/users/{$user->id}/suspend")
            ->assertSessionHasNoErrors();

        $this->assertFalse($user->fresh()->is_suspended);
    }

    public function test_suspended_users_cannot_login_or_keep_a_session(): void
    {
        $user = User::factory()->create(['is_suspended' => true, 'password' => bcrypt('password123')]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->actingAs($user)->get('/')->assertRedirect('/login');
    }

    public function test_superadmin_cannot_suspend_their_own_account(): void
    {
        $admin = $this->superadmin();

        $this->actingAs($admin)
            ->patch("/admin/users/{$admin->id}/suspend")
            ->assertSessionHas('error');

        $this->assertFalse($admin->fresh()->is_suspended);
    }

    public function test_superadmin_can_delete_a_user_without_workspaces(): void
    {
        $admin = $this->superadmin();
        $user = User::factory()->create();

        $this->actingAs($admin)
            ->delete("/admin/users/{$user->id}")
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_user_owning_workspaces_cannot_be_deleted(): void
    {
        $admin = $this->superadmin();
        $owner = User::factory()->create();
        $workspace = $this->makeWorkspace($owner);

        $this->actingAs($admin)
            ->delete("/admin/users/{$owner->id}")
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $owner->id]);
        $this->assertDatabaseHas('workspaces', ['id' => $workspace->id]);
    }

    public function test_superadmin_can_send_a_password_reset_link(): void
    {
        Notification::fake();

        $admin = $this->superadmin();
        $user = User::factory()->create();

        $this->actingAs($admin)
            ->post("/admin/users/{$user->id}/reset-password")
            ->assertSessionHasNoErrors();
    }

    public function test_superadmin_can_delete_a_workspace(): void
    {
        $admin = $this->superadmin();
        $workspace = $this->makeWorkspace();

        $this->actingAs($admin)
            ->delete("/admin/workspaces/{$workspace->id}")
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('workspaces', ['id' => $workspace->id]);
    }

    public function test_admin_page_renders_user_controls(): void
    {
        $admin = $this->superadmin();
        $user = User::factory()->create(['is_suspended' => true]);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Index')
                ->where('users', fn ($users): bool => collect($users)->contains(
                    fn (array $row): bool => $row['id'] === $user->id && $row['is_suspended'] === true,
                ))
            );
    }
}
