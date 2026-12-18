<?php

namespace Tests\Feature;

use App\Models\Classification;
use App\Models\CollectedBarcode;
use App\Models\TombosBff;
use App\Models\User;
use App\Services\EtiquetaAvulsaService;
use App\Services\EtiquetaLombadaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PdfQueuesTest extends TestCase
{
    use RefreshDatabase;

    public function test_barcode_queue_only_includes_collected_items_with_matching_tombo(): void
    {
        TombosBff::factory()->create([
            'barcode' => '31000000001',
            'tombo' => 'T1',
            'classificacao' => 'CDU 100',
        ]);

        CollectedBarcode::factory()->create([
            'barcode' => '31000000001',
            'setor' => 'STL',
            'status' => 'Novo',
        ]);
        CollectedBarcode::factory()->create([
            'barcode' => '31000000002',
            'setor' => 'STL',
            'status' => 'Novo',
        ]);
        Classification::factory()->create([
            'classificacao' => 'CDU 999',
            'setor' => 'STL',
            'status' => 'Novo',
        ]);

        $etiquetas = app(EtiquetaLombadaService::class)->fetchEtiquetas('STL');

        $this->assertCount(1, $etiquetas);
        $this->assertSame('31000000001', $etiquetas[0]->barcode);
        $this->assertSame('CDU 100', $etiquetas[0]->classificacao);
    }

    public function test_classification_queue_is_independent_from_tombos_bff(): void
    {
        Classification::factory()->create([
            'classificacao' => 'CDU 200',
            'setor' => 'STL',
            'status' => 'Novo',
        ]);
        Classification::factory()->create([
            'classificacao' => 'CDU 201',
            'setor' => 'STL',
            'status' => 'Impresso',
        ]);
        Classification::factory()->create([
            'classificacao' => 'CDU 202',
            'setor' => 'SAU',
            'status' => 'Novo',
        ]);

        $etiquetas = app(EtiquetaAvulsaService::class)->fetchEtiquetas('STL');

        $this->assertCount(1, $etiquetas);
        $this->assertSame('CDU 200', $etiquetas[0]->classificacao);
    }

    public function test_stl_user_can_generate_collected_a4_pdf(): void
    {
        $user = User::factory()->create(['setor' => 'STL']);
        TombosBff::factory()->create([
            'barcode' => '31000000031',
            'classificacao' => 'CDU 100',
        ]);
        $collected = CollectedBarcode::factory()->create([
            'barcode' => '31000000031',
            'setor' => 'STL',
            'status' => 'Novo',
        ]);

        $response = $this->actingAs($user)
            ->post('/pdf/generate', ['tipo' => 'avulsa']);

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame('Impresso', $collected->fresh()->status);
    }

    public function test_stl_user_can_generate_classification_a4_pdf(): void
    {
        $user = User::factory()->create(['setor' => 'STL']);
        $classification = Classification::factory()->create([
            'classificacao' => 'CDU 300',
            'setor' => 'STL',
            'status' => 'Novo',
        ]);

        $response = $this->actingAs($user)
            ->post('/pdf/generate', ['tipo' => 'classificacao-a4']);

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertSee('%PDF-', false);
        $this->assertSame('Impresso', $classification->fresh()->status);
    }

    public function test_sau_user_can_generate_classification_a5_pdf(): void
    {
        $user = User::factory()->create(['setor' => 'SAU']);
        $classification = Classification::factory()->create([
            'classificacao' => '301.155 M678b',
            'setor' => 'SAU',
            'status' => 'Novo',
        ]);

        $response = $this->actingAs($user)
            ->post('/pdf/generate', ['tipo' => 'classificacao-a5']);

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame('Impresso', $classification->fresh()->status);
    }
}
