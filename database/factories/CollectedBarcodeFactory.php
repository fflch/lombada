<?php

namespace Database\Factories;

use App\Models\CollectedBarcode;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CollectedBarcode>
 */
class CollectedBarcodeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'barcode' => fake()->unique()->numerify('31##########'),
            'data_coleta' => now(),
            'status' => 'Novo',
            'setor' => fake()->randomElement(['STL', 'SAU', 'PCD', 'Oficina']),
            'user_id' => User::factory(),
        ];
    }
}
