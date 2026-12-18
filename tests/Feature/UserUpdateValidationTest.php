<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserUpdateValidationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['setor' => 'STL']);
        $this->admin->assignRole(Role::findOrCreate('admin', 'web'));
        Role::findOrCreate('stl', 'web');
        Role::findOrCreate('sau', 'web');
    }

    public function test_email_must_be_unique_except_for_the_user_being_updated(): void
    {
        $other = User::factory()->create(['email' => 'outro@usp.br']);
        $user = User::factory()->create(['setor' => 'STL']);
        $user->assignRole('stl');

        $this->actingAs($this->admin)
            ->patch("/users/{$user->id}", [
                'name' => $user->name,
                'email' => $other->email,
                'setor' => 'STL',
                'roles' => ['stl'],
            ])
            ->assertSessionHasErrors('email');

        $this->actingAs($this->admin)
            ->patch("/users/{$user->id}", [
                'name' => $user->name,
                'email' => $user->email,
                'setor' => 'STL',
                'roles' => ['stl'],
            ])
            ->assertRedirect('/users');
    }

    public function test_invalid_role_and_setor_are_rejected_with_validation_errors(): void
    {
        $user = User::factory()->create(['setor' => 'STL']);

        $this->actingAs($this->admin)
            ->patch("/users/{$user->id}", [
                'name' => $user->name,
                'email' => $user->email,
                'setor' => 'INVALIDO',
                'roles' => ['role-inexistente'],
            ])
            ->assertSessionHasErrors(['setor', 'roles.0']);
    }

    public function test_admin_cannot_remove_own_admin_role(): void
    {
        $this->actingAs($this->admin)
            ->patch("/users/{$this->admin->id}", [
                'name' => $this->admin->name,
                'email' => $this->admin->email,
                'setor' => 'STL',
                'roles' => ['stl'],
            ])
            ->assertSessionHasErrors('roles');

        $this->assertTrue($this->admin->fresh()->hasRole('admin'));
    }

    public function test_user_details_can_be_updated_when_no_roles_are_selected(): void
    {
        $user = User::factory()->create([
            'name' => 'Nome antigo',
            'setor' => 'STL',
        ]);

        $this->actingAs($this->admin)
            ->patch("/users/{$user->id}", [
                'name' => 'Nome atualizado',
                'email' => $user->email,
                'setor' => 'SAU',
            ])
            ->assertRedirect('/users');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nome atualizado',
            'setor' => 'SAU',
        ]);
    }

    public function test_admin_can_update_own_details_without_changing_roles(): void
    {
        $this->actingAs($this->admin)
            ->patch("/users/{$this->admin->id}", [
                'name' => 'Nome atualizado',
                'email' => $this->admin->email,
                'setor' => 'SAU',
            ])
            ->assertRedirect('/users');

        $this->assertSame('Nome atualizado', $this->admin->fresh()->name);
        $this->assertTrue($this->admin->fresh()->hasRole('admin'));
    }

    public function test_admin_can_remove_roles_from_another_user(): void
    {
        $user = User::factory()->create(['setor' => 'STL']);
        $user->assignRole('stl');

        $this->actingAs($this->admin)
            ->patch("/users/{$user->id}", [
                'name' => $user->name,
                'email' => $user->email,
                'setor' => $user->setor,
                'roles_present' => '1',
            ])
            ->assertRedirect('/users');

        $this->assertCount(0, $user->fresh()->roles);
    }
}
