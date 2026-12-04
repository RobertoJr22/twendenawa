<?php

namespace Database\Factories;

use App\Enums\EstadoLigacao;
use App\Enums\ParteLigacao;
use App\Models\Encarregado;
use App\Models\EncarregadoEstudante;
use App\Models\Estudante;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EncarregadoEstudante>
 */
class EncarregadoEstudanteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'encarregado_id' => Encarregado::factory(),
            'estudante_id' => Estudante::factory(),
            'parentesco' => fake()->randomElement(['pai', 'mãe', 'tio', 'tia', 'avó', 'avô']),
            'estado' => EstadoLigacao::Pendente,
            'solicitado_por' => ParteLigacao::Encarregado,
        ];
    }

    public function aceite(): static
    {
        return $this->state(fn () => ['estado' => EstadoLigacao::Aceite, 'respondido_em' => now()]);
    }
}
