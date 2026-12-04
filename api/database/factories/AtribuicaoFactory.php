<?php

namespace Database\Factories;

use App\Models\Atribuicao;
use App\Models\Escola;
use App\Models\Motorista;
use App\Models\Rota;
use App\Models\Turno;
use App\Models\Veiculo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Atribuicao>
 */
class AtribuicaoFactory extends Factory
{
    /** Veículo, rota e turno são criados na mesma escola da atribuição. */
    public function definition(): array
    {
        return [
            'escola_id' => Escola::factory(),
            'motorista_id' => Motorista::factory(),
            'veiculo_id' => fn (array $a) => Veiculo::factory()->create(['escola_id' => $a['escola_id']])->id,
            'rota_id' => fn (array $a) => Rota::factory()->create(['escola_id' => $a['escola_id']])->id,
            'turno_id' => fn (array $a) => Turno::factory()->create(['escola_id' => $a['escola_id']])->id,
            'inicio' => now()->subMonth()->toDateString(),
            'fim' => null,
        ];
    }

    public function terminada(): static
    {
        return $this->state(fn () => ['fim' => now()->subDay()->toDateString()]);
    }
}
