<?php

namespace Database\Factories;

use App\Models\Escola;
use App\Models\Turno;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Turno>
 */
class TurnoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'escola_id' => Escola::factory(),
            'nome' => fake()->randomElement(['Manhã', 'Tarde']).' '.fake()->unique()->numberBetween(1, 999999),
            'hora_ida' => '07:00:00',
            'hora_regresso' => '12:30:00',
            'ativo' => true,
        ];
    }
}
