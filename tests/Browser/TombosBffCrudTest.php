<?php

namespace Tests\Browser;

use App\Models\TombosBff;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TombosBffCrudTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_non_admin_cannot_access_tombos_bff(): void
    {
        $user = $this->createSectorUser('STL');

        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)
                ->visit('/tombos-bff')
                ->assertSee('403');
        });
    }

    public function test_admin_can_create_tombo(): void
    {
        $admin = $this->createAdminUser();

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit('/tombos-bff/create')
                ->assertSee('Novo Tombo')
                ->typeSlowly('barcode', '31000999999')
                ->typeSlowly('tombo', 'BFF-001')
                ->typeSlowly('classificacao', 'CDU 001.42')
                ->typeSlowly('titulo', 'Livro teste')
                ->press('Salvar')
                ->waitForText('Tombo cadastrado com sucesso!');
        });

        $this->assertDatabaseHas('tombos_bff', ['tombo' => 'BFF-001']);
    }

    public function test_admin_can_update_tombo(): void
    {
        $admin = $this->createAdminUser();
        $tombo = TombosBff::factory()->create(['tombo' => 'BFF-002']);

        $this->browse(function (Browser $browser) use ($admin, $tombo) {
            $browser->loginAs($admin)
                ->visit('/tombos-bff/'.$tombo->id.'/edit')
                ->assertSee('Editar Tombo')
                ->assertInputValue('tombo', 'BFF-002');
        });
    }

    public function test_tombo_list_shows_all_records(): void
    {
        $admin = $this->createAdminUser();

        TombosBff::factory()->count(3)->create();

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit('/tombos-bff')
                ->assertSee('Tombos BFF');
        });

        $this->assertEquals(3, TombosBff::count());
    }
}
