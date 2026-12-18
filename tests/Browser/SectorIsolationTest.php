<?php

namespace Tests\Browser;

use App\Models\Classification;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class SectorIsolationTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_stl_user_only_sees_stl_data_on_dashboard(): void
    {
        $stl = $this->createSectorUser('STL');
        $sau = $this->createSectorUser('SAU');

        Classification::factory()->create([
            'setor' => 'STL',
            'user_id' => $stl->id,
        ]);
        Classification::factory()->create([
            'setor' => 'SAU',
            'user_id' => $sau->id,
        ]);

        $this->browse(function (Browser $browser) use ($stl) {
            $browser->loginAs($stl)
                ->visit('/dashboard')
                ->assertSee('Dashboard')
                ->assertSee('SETORES ATIVOS')
                ->assertSee('STL')
                ->assertDontSee('SAU');
        });
    }

    public function test_user_with_sector_can_create_classification(): void
    {
        $user = $this->createSectorUser('STL');

        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)
                ->visit('/classifications/create')
                ->assertSee('Cadastrar Códigos de Classificação');
        });
    }

    public function test_user_without_sector_cannot_access(): void
    {
        $this->ensureRolesExist();
        $user = User::factory()->create(['setor' => null]);

        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)
                ->visit('/classifications/create')
                ->assertPathIs('/profile/setor');
        });
    }

    public function test_sau_user_collects_and_generates_pdf(): void
    {
        $user = $this->createSectorUser('SAU');

        Classification::factory()->create([
            'classificacao' => 'TEST-001',
            'setor' => 'SAU',
            'user_id' => $user->id,
        ]);

        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)
                ->visit('/classifications')
                ->assertSee('TEST-001')
                ->visit('/pdf')
                ->assertSee('Gerar Etiquetas')
                ->assertSee('Localização (A5)');
        });
    }

    public function test_stl_user_with_classification_sees_label_type(): void
    {
        $user = $this->createSectorUser('STL');

        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)
                ->visit('/pdf')
                ->assertSee('Gerar Etiquetas')
                ->assertSee('Localização (A4)');
        });
    }

    public function test_pcd_user_has_obras_raras_option(): void
    {
        $user = $this->createSectorUser('PCD');

        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)
                ->visit('/pdf')
                ->assertSee('Gerar Etiquetas')
                ->assertSee('Obras Especiais');
        });
    }
}
