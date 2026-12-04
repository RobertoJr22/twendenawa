<?php

namespace Database\Factories;

use App\Models\Escola;
use App\Models\Rota;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Rota>
 */
class RotaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'escola_id' => Escola::factory(),
            'nome' => 'Rota '.fake()->streetName().' '.fake()->unique()->numberBetween(1, 999999),
            'descricao' => fake()->sentence(),
            'ativo' => true,
        ];
    }
}
