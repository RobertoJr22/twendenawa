<?php

namespace App\Http\Resources;

use App\Models\Ausencia;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Ausencia */
class AusenciaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'estudante_id' => $this->estudante_id,
            'dia' => $this->data->toDateString(),
            'tipo' => $this->tipo->value,
            'motivo' => $this->motivo,
            'criado_em' => $this->created_at?->toIso8601String(),
        ];
    }
}
