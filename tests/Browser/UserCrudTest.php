<?php

namespace Tests\Browser;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class UserCrudTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_admin_can_view_and_update_user(): void
    {
        $admin = $this->createAdminUser();
        $user = User::factory()->create([
            'name' => 'Maria Silva',
            'email' => 'maria@usp.br',
            'setor' => 'STL',
        ]);

        $this->browse(function (Browser $browser) use ($admin) {
            // READ: Listagem
            $browser->loginAs($admin)
                ->visit('/users')
                ->waitForText('Maria Silva')
                ->assertSee('maria@usp.br')
                ->assertSee('STL');

            // UPDATE: Editar
            $browser->clickLink('Editar')
                ->waitForText('Editar Usuário')
                ->typeSlowly('name', 'Maria Silva Atualizada')
                ->press('Salvar Alterações')
                ->waitForText('Maria Silva Atualizada');
        });
    }

    public function test_non_admin_cannot_access_user_management(): void
    {
        $user = $this->createSectorUser('STL');

        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)
                ->visit('/users')
                ->assertSee('403');
        });
    }

    public function test_admin_can_view_user_list(): void
    {
        $admin = $this->createAdminUser();
        User::factory()->create(['name' => 'João Teste']);
        User::factory()->create(['name' => 'Ana Teste']);

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit('/users')
                ->waitForText('João Teste')
                ->assertSee('Ana Teste');
        });
    }
}
