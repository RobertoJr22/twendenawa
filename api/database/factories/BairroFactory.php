<?php

namespace Database\Factories;

use App\Models\Bairro;
use App\Models\Distrito;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Bairro>
 */
class BairroFactory extends Factory
{
    public function definition(): array
    {
        return [
            'distrito_id' => Distrito::factory(),
            'nome' => fake()->streetName().' '.fake()->unique()->numberBetween(1, 999999),
        ];
    }
}
