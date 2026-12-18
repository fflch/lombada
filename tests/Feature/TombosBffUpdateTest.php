<?php

namespace Tests\Feature;

use App\Models\TombosBff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TombosBffUpdateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['admin', 'stl', 'sau', 'pcd', 'oficina'] as $role) {
            Role::findOrCreate($role, 'web');
        }
        foreach (['admin', 'boss', 'manager', 'poweruser', 'user'] as $perm) {
            Permission::findOrCreate($perm, 'senhaunica');
        }
    }

    public function test_admin_can_update_tombo(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $tombo = TombosBff::factory()->create([
            'tombo' => 'ORIGINAL',
        ]);

        $response = $this->actingAs($admin)
            ->patch("/tombos-bff/{$tombo->id}", [
                'barcode' => $tombo->barcode,
                'tombo' => 'UPDATED',
            ]);

        $response->assertRedirect('/tombos-bff');
        $this->assertDatabaseHas('tombos_bff', [
            'id' => $tombo->id,
            'tombo' => 'UPDATED',
        ]);
    }

    public function test_non_admin_cannot_update_tombo(): void
    {
        $user = User::factory()->create(['setor' => 'STL']);
        $tombo = TombosBff::factory()->create();

        $response = $this->actingAs($user)
            ->patch("/tombos-bff/{$tombo->id}", [
                'barcode' => $tombo->barcode,
                'tombo' => 'HACKED',
            ]);

        $response->assertStatus(403);
    }

    public function test_update_validates_barcode(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $tombo = TombosBff::factory()->create();

        $response = $this->actingAs($admin)
            ->patch("/tombos-bff/{$tombo->id}", [
                'barcode' => '',
                'tombo' => 'INVALID',
            ]);

        $response->assertSessionHasErrors('barcode');
    }
}
