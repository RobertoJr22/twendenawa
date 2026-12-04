<?php

namespace Database\Factories;

use App\Models\Marca;
use App\Models\Modelo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Modelo>
 */
class ModeloFactory extends Factory
{
    public function definition(): array
    {
        return [
            'marca_id' => Marca::factory(),
            'nome' => fake()->unique()->bothify('Modelo ??-###'),
        ];
    }
}
