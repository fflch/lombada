<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileSectorTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_without_sector_can_choose_one(): void
    {
        $user = User::factory()->create(['setor' => null]);

        $this->actingAs($user)
            ->post('/profile/setor', ['setor' => 'SAU'])
            ->assertRedirect('/dashboard');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'setor' => 'SAU',
        ]);
    }

    public function test_user_cannot_change_an_existing_sector(): void
    {
        $user = User::factory()->create(['setor' => 'STL']);

        $this->actingAs($user)
            ->post('/profile/setor', ['setor' => 'SAU'])
            ->assertRedirect('/dashboard');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'setor' => 'STL',
        ]);
    }

    public function test_profile_form_is_closed_after_sector_is_defined(): void
    {
        $user = User::factory()->create(['setor' => 'STL']);

        $this->actingAs($user)
            ->get('/profile/setor')
            ->assertRedirect('/dashboard');
    }

    public function test_admin_sector_is_not_available_in_profile(): void
    {
        $user = User::factory()->create(['setor' => null]);

        $this->actingAs($user)
            ->post('/profile/setor', ['setor' => 'ADMIN'])
            ->assertSessionHasErrors('setor');
    }
}
