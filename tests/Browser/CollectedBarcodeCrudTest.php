<?php

namespace Tests\Browser;

use App\Models\CollectedBarcode;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class CollectedBarcodeCrudTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_user_can_register_collected_barcodes(): void
    {
        $user = $this->createSectorUser('STL');

        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)
                ->visit('/collected-barcodes/create')
                ->assertSee('Cadastrar Barras para Coleta')
                ->typeSlowly('barcodes', "31000123456\n31000789101\n31000111213")
                ->press('Registrar Códigos para Coleta')
                ->waitForText('3 código(s) de barras registrado(s) com sucesso!');
        });

        $this->assertDatabaseHas('coletados', ['barcode' => '31000123456']);
        $this->assertDatabaseHas('coletados', ['barcode' => '31000789101']);
        $this->assertDatabaseHas('coletados', ['barcode' => '31000111213']);
        $this->assertEquals(3, CollectedBarcode::count());
    }

    public function test_duplicate_barcodes_are_ignored(): void
    {
        $user = $this->createSectorUser('STL');

        CollectedBarcode::factory()->create([
            'barcode' => '31000123456',
            'setor' => 'STL',
            'user_id' => $user->id,
        ]);

        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)
                ->visit('/collected-barcodes/create')
                ->typeSlowly('barcodes', "31000123456\n31999999999")
                ->press('Registrar Códigos para Coleta')
                ->waitForText('1 código(s) de barras registrado(s)')
                ->assertSee('1 código(s) já estavam registrados');
        });

        $this->assertEquals(2, CollectedBarcode::count());
    }

    public function test_user_without_sector_is_redirected(): void
    {
        $this->ensureRolesExist();
        $user = User::factory()->create(['setor' => null]);

        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)
                ->visit('/collected-barcodes/create')
                ->assertPathIs('/profile/setor');
        });
    }
}
