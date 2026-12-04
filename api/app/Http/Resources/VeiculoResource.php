<?php

namespace App\Http\Resources;

use App\Models\Veiculo;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Veiculo */
class VeiculoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'matricula' => $this->matricula,
            'vin' => $this->vin,
            'capacidade' => $this->capacidade,
            'cor' => $this->cor,
            'ativo' => $this->ativo,
            'modelo' => $this->whenLoaded('modelo', fn () => [
                'id' => $this->modelo->id,
                'nome' => $this->modelo->nome,
                'marca' => $this->modelo->relationLoaded('marca')
                    ? ['id' => $this->modelo->marca->id, 'nome' => $this->modelo->marca->nome]
                    : null,
            ]),
            'em_servico' => $this->when(
                isset($this->atribuicoes_activas_count),
                fn () => $this->atribuicoes_activas_count > 0
            ),
            'criado_em' => $this->created_at?->toIso8601String(),
        ];
    }
}
