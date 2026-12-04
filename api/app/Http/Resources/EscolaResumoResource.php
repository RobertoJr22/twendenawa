<?php

namespace App\Http\Resources;

use App\Models\Escola;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Resumo de uma escola (para incluir dentro de outros recursos). @mixin Escola */
class EscolaResumoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'telefone' => $this->telefone,
            'foto' => $this->foto,
        ];
    }
}
