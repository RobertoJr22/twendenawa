<?php

namespace Database\Factories;

use App\Models\Paragem;
use App\Models\Rota;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Paragem>
 */
class ParagemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'rota_id' => Rota::factory(),
            'ordem' => fake()->unique()->numberBetween(1, 100000),
            'nome' => fake()->streetName(),
            'latitude' => fake()->latitude(-8.95, -8.75),
            'longitude' => fake()->longitude(13.15, 13.35),
        ];
    }
}
