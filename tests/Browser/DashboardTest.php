<?php

namespace Tests\Browser;

use App\Models\Classification;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class DashboardTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_dashboard_shows_statistics(): void
    {
        $user = $this->createSectorUser('STL');

        Classification::factory()->count(5)->create([
            'setor' => 'STL',
            'user_id' => $user->id,
        ]);
        Classification::factory()->count(3)->create([
            'setor' => 'SAU',
        ]);

        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)
                ->visit('/dashboard')
                ->assertSee('Dashboard')
                ->assertSee('TOTAL DE ETIQUETAS')
                ->assertSee('5')
                ->assertSee('SETORES ATIVOS')
                ->assertSee('STL')
                ->assertDontSee('SAU');
        });
    }

    public function test_dashboard_shows_empty_state(): void
    {
        $user = $this->createSectorUser('STL');

        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)
                ->visit('/dashboard')
                ->assertSee('Dashboard')
                ->assertSee('0')
                ->assertSee('Ações Rápidas');
        });
    }

    public function test_dashboard_requires_authentication(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/dashboard')
                ->assertPathIs('/login');
        });
    }
}
