<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'codpes' => fake()->unique()->numberBetween(100000, 999999),
            'nusp' => (string) fake()->unique()->numberBetween(100000, 999999),
            'setor' => fake()->randomElement(['STL', 'SAU', 'PCD', 'Oficina']),
            'remember_token' => Str::random(10),
        ];
    }
}
