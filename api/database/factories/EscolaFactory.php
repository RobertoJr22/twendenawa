<?php

namespace Database\Factories;

use App\Models\Bairro;
use App\Models\Escola;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Escola>
 */
class EscolaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nome' => 'Colégio '.fake()->lastName().' '.fake()->unique()->numberBetween(1, 999999),
            'nif' => fake()->unique()->numerify('##########'),
            'email' => fake()->unique()->companyEmail(),
            'telefone' => '+2442'.fake()->numerify('########'),
            'bairro_id' => Bairro::factory(),
            'morada' => fake()->streetAddress(),
            'latitude' => fake()->latitude(-8.95, -8.75),
            'longitude' => fake()->longitude(13.15, 13.35),
            'ativo' => true,
        ];
    }
}
