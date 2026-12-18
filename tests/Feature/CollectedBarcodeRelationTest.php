<?php

namespace Tests\Feature;

use App\Models\CollectedBarcode;
use App\Models\TombosBff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CollectedBarcodeRelationTest extends TestCase
{
    use RefreshDatabase;

    public function test_tombos_bff_relation_matches_barcode_not_tombo(): void
    {
        $tombo = TombosBff::factory()->create([
            'barcode' => '20900000001',
            'tombo' => 'M999999',
        ]);

        $collected = CollectedBarcode::factory()->create([
            'barcode' => '20900000001',
        ]);

        $this->assertTrue($collected->tombosBff->is($tombo));
    }
}
