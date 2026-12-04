<?php

namespace Database\Factories;

use App\Models\Distrito;
use App\Models\Municipio;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Distrito>
 */
class DistritoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'municipio_id' => Municipio::factory(),
            'nome' => 'Distrito '.fake()->unique()->numberBetween(1, 999999),
        ];
    }
}
