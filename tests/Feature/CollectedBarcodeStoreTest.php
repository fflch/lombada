<?php

namespace Tests\Feature;

use App\Models\CollectedBarcode;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CollectedBarcodeStoreTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        (new User)->criarPermissoesPadrao();
    }

    public function test_barcode_longer_than_column_is_rejected(): void
    {
        $user = User::factory()->create(['setor' => 'STL']);

        $this->actingAs($user)
            ->post('/collected-barcodes', [
                'barcodes' => str_repeat('9', 101),
            ])
            ->assertRedirect('/collected-barcodes/create')
            ->assertSessionHasErrors('barcodes');

        $this->assertDatabaseCount('coletados', 0);
    }

    public function test_database_rejects_duplicate_barcode_in_same_sector(): void
    {
        CollectedBarcode::factory()->create(['barcode' => '31000123456', 'setor' => 'STL']);

        $this->expectException(QueryException::class);

        CollectedBarcode::factory()->create(['barcode' => '31000123456', 'setor' => 'STL']);
    }

    public function test_same_barcode_is_allowed_in_another_sector(): void
    {
        CollectedBarcode::factory()->create(['barcode' => '31000123456', 'setor' => 'STL']);
        CollectedBarcode::factory()->create(['barcode' => '31000123456', 'setor' => 'SAU']);

        $this->assertDatabaseCount('coletados', 2);
    }

    public function test_existing_barcode_is_ignored_and_new_one_is_inserted(): void
    {
        $user = User::factory()->create(['setor' => 'STL']);

        CollectedBarcode::factory()->create([
            'barcode' => '31000123456',
            'setor' => 'STL',
            'status' => 'Novo',
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->post('/collected-barcodes', [
                'barcodes' => "31000123456\n31999999999",
            ])
            ->assertRedirect('/collected-barcodes/create')
            ->assertSessionHas('success', '1 código(s) de barras registrado(s) com sucesso! 1 código(s) já estavam registrados.');

        $this->assertEquals(2, CollectedBarcode::count());
        $this->assertDatabaseHas('coletados', ['barcode' => '31999999999', 'setor' => 'STL']);
    }
}
