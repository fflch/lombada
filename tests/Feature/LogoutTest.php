<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_logout_requires_post(): void
    {
        $this->get('/logout')->assertStatus(405);
    }

    public function test_authenticated_user_can_logout_with_post(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect('/login/sair');

        $this->assertGuest();
    }
}
