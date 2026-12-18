<?php

namespace Database\Factories;

use App\Models\Classification;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Classification>
 */
class ClassificationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'barcode' => null,
            'classificacao' => fake()->unique()->bothify('CDU ###.###'),
            'data_coleta' => now(),
            'data' => now(),
            'status' => 'Novo',
            'setor' => fake()->randomElement(['STL', 'SAU', 'PCD', 'Oficina']),
            'user_id' => User::factory(),
        ];
    }
}
