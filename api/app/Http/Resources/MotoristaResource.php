<?php

namespace App\Http\Resources;

use App\Models\Motorista;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Motorista */
class MotoristaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'data_nascimento' => $this->data_nascimento?->toDateString(),
            'bi' => $this->bi,
            'sexo' => $this->sexo?->value,
            'endereco' => $this->endereco,
            'carta_numero' => $this->carta_numero,
            'carta_validade' => $this->carta_validade?->toDateString(),
        ];
    }
}
