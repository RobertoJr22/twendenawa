<?php

namespace App\Http\Resources;

use App\Models\Embarque;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Embarque */
class EmbarqueResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'estudante_id' => $this->estudante_id,
            'estudante' => $this->whenLoaded('estudante', fn () => new UtilizadorPublicoResource($this->estudante->user)),
            'paragem' => $this->whenLoaded('paragem', fn () => $this->paragem
                ? ['id' => $this->paragem->id, 'nome' => $this->paragem->nome, 'ordem' => $this->paragem->ordem]
                : null),
            'situacao' => $this->situacao(),
            'viagem' => $this->whenLoaded('viagem', fn () => new ViagemResource($this->viagem)),
            'embarcou_em' => $this->embarcou_em?->toIso8601String(),
            'desembarcou_em' => $this->desembarcou_em?->toIso8601String(),
        ];
    }

    private function situacao(): string
    {
        return match (true) {
            $this->ausente => 'ausente',
            $this->desembarcou_em !== null => 'desembarcou',
            $this->embarcou_em !== null => 'a_bordo',
            default => 'por_embarcar',
        };
    }
}
