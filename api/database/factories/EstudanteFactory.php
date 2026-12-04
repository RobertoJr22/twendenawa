<?php

namespace Database\Factories;

use App\Enums\Papel;
use App\Enums\Sexo;
use App\Models\Estudante;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Estudante>
 */
class EstudanteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->papel(Papel::Estudante),
            'data_nascimento' => fake()->dateTimeBetween('-18 years', '-6 years'),
            'sexo' => fake()->randomElement(Sexo::cases()),
            'endereco' => fake()->streetAddress(),
        ];
    }

    /** Estudante pequeno, sem login, criado por outra pessoa. */
    public function semLogin(?User $criadoPor = null): static
    {
        return $this->state(fn () => [
            'user_id' => User::factory()->papel(Papel::Estudante)->semLogin(),
            'criado_por_id' => $criadoPor?->id,
        ]);
    }
}
