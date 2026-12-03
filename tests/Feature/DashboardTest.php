<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\InteractsWithWorkspaces;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use InteractsWithWorkspaces, RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_the_workspace_overview_renders_real_metrics(): void
    {
        $workspace = $this->makeWorkspace();

        $this->actingAs($workspace->owner)
            ->get("/workspaces/{$workspace->slug}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Overview')
                ->where('health.status', 'ok')
                ->where('stats.monitors', 0)
                ->where('stats.incidents', 0)
                ->has('series', 14)
            );
    }

    public function test_root_redirects_to_the_first_workspace(): void
    {
        $workspace = $this->makeWorkspace();

        $this->actingAs($workspace->owner)
            ->get('/')
            ->assertRedirect("/workspaces/{$workspace->slug}");
    }

    public function test_unverified_members_cannot_open_the_dashboard(): void
    {
        $owner = User::factory()->unverified()->create();
        $workspace = $this->makeWorkspace($owner);

        $this->actingAs($owner)
            ->get("/workspaces/{$workspace->slug}")
            ->assertRedirect('/verify-email');
    }
}
