<?php

namespace App\Http\Resources;

use App\Models\Ausencia;
use App\Models\Embarque;
use App\Models\Matricula;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Uma linha da lista do motorista: o estudante, a sua paragem, se avisou que falta
 * e em que situação está nesta viagem.
 *
 * @property-read array{matricula: Matricula, embarque: ?Embarque, ausencia: ?Ausencia} $resource
 */
class EstudanteEsperadoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        ['matricula' => $matricula, 'embarque' => $embarque, 'ausencia' => $ausencia] = $this->resource;

        return [
            'estudante_id' => $matricula->estudante_id,
            'estudante' => new UtilizadorPublicoResource($matricula->estudante->user),
            'paragem' => $matricula->paragem
                ? ['id' => $matricula->paragem->id, 'nome' => $matricula->paragem->nome, 'ordem' => $matricula->paragem->ordem]
                : null,
            'aviso_ausencia' => $ausencia ? ['tipo' => $ausencia->tipo->value, 'motivo' => $ausencia->motivo] : null,
            'situacao' => match (true) {
                (bool) $embarque?->ausente => 'ausente',
                $embarque?->desembarcou_em !== null => 'desembarcou',
                $embarque?->embarcou_em !== null => 'a_bordo',
                default => 'por_embarcar',
            },
            'embarcou_em' => $embarque?->embarcou_em?->toIso8601String(),
            'desembarcou_em' => $embarque?->desembarcou_em?->toIso8601String(),
        ];
    }
}
