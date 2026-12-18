<?php

namespace Tests\Browser;

use App\Models\Classification;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ClassificationCrudTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_user_can_register_classification_codes(): void
    {
        $user = $this->createSectorUser('STL');

        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)
                ->visit('/classifications/create')
                ->assertSee('Cadastrar Códigos de Classificação')
                ->typeSlowly('codigos', "CDU 821.134.3\nB869p\n025.4:004")
                ->press('Salvar Códigos de Classificação')
                ->waitForText('3 código(s) salvo(s) com sucesso!');
        });

        $this->assertDatabaseHas('tbclassificacao', ['classificacao' => 'CDU 821.134.3']);
        $this->assertDatabaseHas('tbclassificacao', ['classificacao' => 'B869p']);
        $this->assertDatabaseHas('tbclassificacao', ['classificacao' => '025.4:004']);
        $this->assertEquals(3, Classification::count());
    }

    public function test_duplicate_codes_are_ignored(): void
    {
        $user = $this->createSectorUser('STL');

        Classification::factory()->create([
            'classificacao' => 'CDU 821.134.3',
            'setor' => 'STL',
            'user_id' => $user->id,
        ]);

        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)
                ->visit('/classifications/create')
                ->typeSlowly('codigos', "CDU 821.134.3\nNovoCodigo")
                ->press('Salvar Códigos de Classificação')
                ->waitForText('1 código(s) salvo(s)')
                ->assertSee('1 código(s) já existiam');
        });

        $this->assertEquals(2, Classification::count());
    }

    public function test_user_without_sector_is_redirected(): void
    {
        $this->ensureRolesExist();
        $user = User::factory()->create(['setor' => null]);

        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)
                ->visit('/classifications/create')
                ->assertPathIs('/profile/setor');
        });
    }
}
