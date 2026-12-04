<?php

namespace App\Http\Resources;

use App\Models\Encarregado;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Encarregado */
class EncarregadoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'data_nascimento' => $this->data_nascimento?->toDateString(),
            'bi' => $this->bi,
            'sexo' => $this->sexo?->value,
            'endereco' => $this->endereco,
        ];
    }
}
