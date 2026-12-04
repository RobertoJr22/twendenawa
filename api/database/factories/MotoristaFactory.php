<?php

namespace Database\Factories;

use App\Enums\Papel;
use App\Enums\Sexo;
use App\Models\Motorista;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Motorista>
 */
class MotoristaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->papel(Papel::Motorista),
            'data_nascimento' => fake()->dateTimeBetween('-60 years', '-25 years'),
            'bi' => fake()->unique()->bothify('#########??###'),
            'sexo' => fake()->randomElement(Sexo::cases()),
            'endereco' => fake()->streetAddress(),
            'carta_numero' => fake()->unique()->numerify('LD-#######'),
            'carta_validade' => fake()->dateTimeBetween('+1 year', '+5 years'),
        ];
    }
}
