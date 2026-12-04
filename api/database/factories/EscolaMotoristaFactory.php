<?php

namespace Database\Factories;

use App\Enums\EstadoLigacao;
use App\Enums\ParteLigacao;
use App\Models\Escola;
use App\Models\EscolaMotorista;
use App\Models\Motorista;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EscolaMotorista>
 */
class EscolaMotoristaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'escola_id' => Escola::factory(),
            'motorista_id' => Motorista::factory(),
            'estado' => EstadoLigacao::Pendente,
            'solicitado_por' => ParteLigacao::Escola,
        ];
    }

    public function aceite(): static
    {
        return $this->state(fn () => ['estado' => EstadoLigacao::Aceite, 'respondido_em' => now()]);
    }
}
