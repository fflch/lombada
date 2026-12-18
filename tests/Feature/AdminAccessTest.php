<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_sector_user_without_permissions_gets_403_not_500(): void
    {
        $user = User::factory()->create(['setor' => 'STL']);

        $this->actingAs($user)
            ->get('/users')
            ->assertForbidden();
    }

    public function test_admin_can_access_user_management(): void
    {
        $admin = User::factory()->create(['setor' => 'STL']);
        $admin->assignRole(Role::findOrCreate('admin', 'web'));

        $this->actingAs($admin)
            ->get('/users')
            ->assertOk();
    }
}
