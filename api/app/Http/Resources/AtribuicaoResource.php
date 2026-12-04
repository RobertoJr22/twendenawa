<?php

namespace App\Http\Resources;

use App\Models\Atribuicao;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Atribuicao */
class AtribuicaoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'activa' => $this->fim === null,
            'inicio' => $this->inicio?->toDateString(),
            'fim' => $this->fim?->toDateString(),
            'escola' => $this->whenLoaded('escola', fn () => new EscolaResumoResource($this->escola)),
            'motorista' => $this->whenLoaded('motorista', fn () => [
                'id' => $this->motorista->id,
                'utilizador' => new UtilizadorPublicoResource($this->motorista->user),
            ]),
            'veiculo' => $this->whenLoaded('veiculo', fn () => new VeiculoResource($this->veiculo)),
            'rota' => $this->whenLoaded('rota', fn () => new RotaResource($this->rota)),
            'turno' => $this->whenLoaded('turno', fn () => new TurnoResource($this->turno)),
        ];
    }
}
