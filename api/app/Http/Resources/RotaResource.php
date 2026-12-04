<?php

namespace App\Http\Resources;

use App\Models\Rota;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Rota */
class RotaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'descricao' => $this->descricao,
            'ativo' => $this->ativo,
            'total_paragens' => $this->whenCounted('paragens'),
            'paragens' => ParagemResource::collection($this->whenLoaded('paragens')),
            'criado_em' => $this->created_at?->toIso8601String(),
        ];
    }
}
