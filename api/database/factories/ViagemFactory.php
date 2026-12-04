<?php

namespace Database\Factories;

use App\Enums\EstadoViagem;
use App\Enums\TipoViagem;
use App\Models\Atribuicao;
use App\Models\Viagem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Viagem>
 */
class ViagemFactory extends Factory
{
    /** Copia escola, motorista, veículo, rota e turno da atribuição. */
    public function definition(): array
    {
        return [
            'atribuicao_id' => Atribuicao::factory(),
            'escola_id' => fn (array $a) => Atribuicao::find($a['atribuicao_id'])->escola_id,
            'motorista_id' => fn (array $a) => Atribuicao::find($a['atribuicao_id'])->motorista_id,
            'veiculo_id' => fn (array $a) => Atribuicao::find($a['atribuicao_id'])->veiculo_id,
            'rota_id' => fn (array $a) => Atribuicao::find($a['atribuicao_id'])->rota_id,
            'turno_id' => fn (array $a) => Atribuicao::find($a['atribuicao_id'])->turno_id,
            'tipo' => TipoViagem::Ida,
            'data' => now()->toDateString(),
            'estado' => EstadoViagem::Preparacao,
        ];
    }

    public function emCurso(): static
    {
        return $this->state(fn () => ['estado' => EstadoViagem::EmCurso, 'iniciada_em' => now()]);
    }
}
