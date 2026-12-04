<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Item de catálogo (município, distrito, bairro, marca, modelo): id, nome e o pai, se houver. */
class CatalogoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return array_filter([
            'id' => $this->id,
            'nome' => $this->nome,
            'municipio_id' => $this->municipio_id ?? null,
            'distrito_id' => $this->distrito_id ?? null,
            'marca_id' => $this->marca_id ?? null,
        ], fn ($valor) => $valor !== null);
    }
}
