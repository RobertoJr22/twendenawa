<?php

namespace Database\Factories;

use App\Models\Escola;
use App\Models\Modelo;
use App\Models\Veiculo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Veiculo>
 */
class VeiculoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'escola_id' => Escola::factory(),
            'modelo_id' => Modelo::factory(),
            'matricula' => fake()->unique()->bothify('LD-##-##-??'),
            'vin' => strtoupper(fake()->unique()->bothify('?????????????????')),
            'capacidade' => fake()->numberBetween(12, 30),
            'cor' => fake()->safeColorName(),
            'ativo' => true,
        ];
    }
}
