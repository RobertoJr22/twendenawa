<?php

namespace App\Http\Resources;

use App\Models\Viagem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Viagem */
class ViagemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tipo' => $this->tipo->value,
            'dia' => $this->data->toDateString(),
            'estado' => $this->estado->value,
            'hora_prevista' => $this->when($this->relationLoaded('turno'), fn () => $this->horaPrevista()?->toIso8601String()),
            'iniciada_em' => $this->iniciada_em?->toIso8601String(),
            'terminada_em' => $this->terminada_em?->toIso8601String(),
            'atraso_minutos' => $this->when($this->relationLoaded('turno'), fn () => $this->atrasoMinutos()),
            'escola' => $this->whenLoaded('escola', fn () => new EscolaResumoResource($this->escola)),
            'motorista' => $this->whenLoaded('motorista', fn () => [
                'id' => $this->motorista->id,
                'utilizador' => new UtilizadorPublicoResource($this->motorista->user),
            ]),
            'veiculo' => $this->whenLoaded('veiculo', fn () => [
                'id' => $this->veiculo->id,
                'matricula' => $this->veiculo->matricula,
                'cor' => $this->veiculo->cor,
            ]),
            'rota' => $this->whenLoaded('rota', fn () => ['id' => $this->rota->id, 'nome' => $this->rota->nome]),
            'turno' => $this->whenLoaded('turno', fn () => new TurnoResource($this->turno)),
            'totais' => $this->when(isset($this->embarcados_count), fn () => [
                'embarcados' => (int) $this->embarcados_count,
                'a_bordo' => (int) $this->a_bordo_count,
                'ausentes' => (int) $this->ausentes_count,
                'ocorrencias' => (int) ($this->ocorrencias_count ?? 0),
            ]),
            'embarques' => EmbarqueResource::collection($this->whenLoaded('embarques')),
            'ocorrencias' => OcorrenciaResource::collection($this->whenLoaded('ocorrencias')),
        ];
    }
}
