<?php

namespace Database\Factories;

use App\Models\Marca;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Marca>
 */
class MarcaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nome' => fake()->company().' '.fake()->unique()->numberBetween(1, 999999),
        ];
    }
}
