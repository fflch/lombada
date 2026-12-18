<?php

namespace Database\Factories;

use App\Models\CollectedBarcode;
use Illuminate\Database\Eloquent\Factories\Factory;

class TombosBffFactory extends Factory
{
    public function definition(): array
    {
        return [
            'barcode' => fake()->unique()->numerify('31##########'),
            'tombo' => fake()->unique()->numerify('########'),
            'classificacao' => fake()->unique()->bothify('CDU ###.###'),
            'titulo' => fake()->sentence(4),
        ];
    }

    public function forCollectedBarcode(CollectedBarcode $collected): static
    {
        return $this->state(fn () => [
            'barcode' => $collected->barcode,
        ]);
    }

    public function comEspecial(): static
    {
        return $this->state(fn () => [
            'classificacao' => 'ESP '.fake()->bothify('###.###'),
        ]);
    }
}
