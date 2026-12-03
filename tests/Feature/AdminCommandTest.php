<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_existing_user_can_be_promoted_to_administrator(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $this->artisan('users:promote', ['email' => $user->email])
            ->assertSuccessful();

        $this->assertTrue($user->fresh()->is_admin);
    }

    public function test_unknown_emails_are_rejected(): void
    {
        $this->artisan('users:promote', ['email' => 'missing@example.com'])
            ->assertFailed();
    }
}
