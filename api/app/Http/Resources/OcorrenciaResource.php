<?php

namespace App\Http\Resources;

use App\Models\Ocorrencia;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Ocorrencia */
class OcorrenciaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'viagem_id' => $this->viagem_id,
            'categoria' => $this->categoria->value,
            'descricao' => $this->descricao,
            'registada_em' => $this->created_at?->toIso8601String(),
        ];
    }
}
