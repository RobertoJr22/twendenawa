<?php

namespace Database\Factories;

use App\Enums\Papel;
use App\Enums\Sexo;
use App\Models\Encarregado;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Encarregado>
 */
class EncarregadoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->papel(Papel::Encarregado),
            'data_nascimento' => fake()->dateTimeBetween('-65 years', '-25 years'),
            'bi' => fake()->unique()->bothify('#########??###'),
            'sexo' => fake()->randomElement(Sexo::cases()),
            'endereco' => fake()->streetAddress(),
        ];
    }
}
