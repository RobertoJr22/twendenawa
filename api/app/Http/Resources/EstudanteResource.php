<?php

namespace App\Http\Resources;

use App\Models\Estudante;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Estudante */
class EstudanteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'data_nascimento' => $this->data_nascimento?->toDateString(),
            'idade' => $this->data_nascimento?->age,
            'sexo' => $this->sexo?->value,
            'endereco' => $this->endereco,
        ];
    }
}
