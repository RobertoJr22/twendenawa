<?php

namespace Database\Factories;

use App\Enums\EstadoLigacao;
use App\Enums\ParteLigacao;
use App\Models\Escola;
use App\Models\Estudante;
use App\Models\Matricula;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Matricula>
 */
class MatriculaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'escola_id' => Escola::factory(),
            'estudante_id' => Estudante::factory(),
            'estado' => EstadoLigacao::Pendente,
            'solicitado_por' => ParteLigacao::Escola,
        ];
    }

    public function aceite(): static
    {
        return $this->state(fn () => ['estado' => EstadoLigacao::Aceite, 'respondido_em' => now()]);
    }
}
