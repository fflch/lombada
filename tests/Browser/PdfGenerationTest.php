<?php

namespace Tests\Browser;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class PdfGenerationTest extends DuskTestCase
{
    use DatabaseMigrations;

    /**
     * Testa que a página de PDF carrega com as opções disponíveis para o STL.
     * STL tem: Localização (A4), Códigos de Barra (Code 128), Coletados A4.
     */
    public function test_pdf_page_shows_available_label_types(): void
    {
        $user = $this->createSectorUser('STL');

        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)
                ->visit('/pdf')
                ->assertSee('Gerar Etiquetas')
                ->assertSee('Localização (A4)')
                ->assertSee('Códigos de Barra')
                ->assertSee('Coletados A4');
        });
    }

    /**
     * Testa que as opções de etiqueta são filtradas por setor.
     * SAU vê: Localização (A5), Coleta A4, Coleta A5. Não vê Códigos de Barra (admin only).
     */
    public function test_pdf_options_filtered_by_sector(): void
    {
        $user = $this->createSectorUser('SAU');

        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)
                ->visit('/pdf')
                ->assertSee('Coletados Lombada')
                ->assertDontSee('Códigos de Barra');
        });
    }

    /**
     * Testa que geração de PDF de classificação sem dados retorna aviso.
     * O STL tem etiqueta "Localização (A4)" — clicamos no form dessa opção.
     */
    public function test_classification_pdf_without_data_shows_warning(): void
    {
        $user = $this->createSectorUser('STL');

        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)
                ->visit('/pdf')
                ->assertSee('Gerar Etiquetas');

            $browser->script(
                "document.querySelector('form input[value=\"classificacao-a4\"]').closest('form').submit()"
            );

            $browser->waitForText('Nenhuma etiqueta encontrada para impressão');
        });
    }

    /**
     * Testa que admin vê todos os tipos de etiqueta.
     */
    public function test_admin_sees_all_label_types(): void
    {
        $admin = $this->createAdminUser();

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit('/pdf')
                ->assertSee('Localização (A5)')
                ->assertSee('Localização (A4)')
                ->assertSee('Códigos de Barra')
                ->assertSee('Coletados Lombada');
        });
    }
}
