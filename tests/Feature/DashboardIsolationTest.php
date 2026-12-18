<?php

namespace Tests\Feature;

use App\Models\Classification;
use App\Models\CollectedBarcode;
use App\Models\TombosBff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DashboardIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_sector_user_only_sees_own_sector_totals(): void
    {
        $stl = User::factory()->create(['setor' => 'STL']);
        $sau = User::factory()->create(['setor' => 'SAU']);

        Classification::factory()->count(2)->create(['setor' => 'STL', 'user_id' => $stl->id]);
        Classification::factory()->count(3)->create(['setor' => 'SAU', 'user_id' => $sau->id]);
        CollectedBarcode::factory()->create(['setor' => 'STL', 'user_id' => $stl->id]);
        CollectedBarcode::factory()->count(4)->create(['setor' => 'SAU', 'user_id' => $sau->id]);
        TombosBff::factory()->count(5)->create();

        $this->actingAs($stl)
            ->get('/dashboard')
            ->assertOk()
            ->assertViewHas('summary', function (array $summary): bool {
                return $summary['total_classifications'] === 2
                    && $summary['total_collected'] === 1
                    && $summary['total_tombos'] === 5
                    && $summary['active_sectors'] === 1
                    && array_keys($summary['stats_by_sector']) === ['STL'];
            });
    }

    public function test_user_without_sector_sees_empty_summary_not_global_data(): void
    {
        $user = User::factory()->create(['setor' => null]);
        Classification::factory()->create(['setor' => 'SAU']);
        TombosBff::factory()->count(3)->create();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertViewHas('summary', function (array $summary): bool {
                return $summary['total_classifications'] === 0
                    && $summary['total_collected'] === 0
                    && $summary['total_tombos'] === 3
                    && $summary['active_sectors'] === 0
                    && $summary['stats_by_sector'] === [];
            });
    }

    public function test_admin_sees_global_summary(): void
    {
        $admin = User::factory()->create(['setor' => 'STL']);
        $admin->assignRole(Role::findOrCreate('admin', 'web'));

        Classification::factory()->create(['setor' => 'STL']);
        Classification::factory()->create(['setor' => 'SAU']);
        TombosBff::factory()->count(7)->create();

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Base de Tombos')
            ->assertSee('7')
            ->assertViewHas('summary', function (array $summary): bool {
                return $summary['total_classifications'] === 2
                    && $summary['total_tombos'] === 7
                    && $summary['active_sectors'] === 2;
            });
    }
}
