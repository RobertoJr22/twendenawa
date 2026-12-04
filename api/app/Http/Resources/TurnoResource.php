<?php

namespace App\Http\Resources;

use App\Models\Turno;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Turno */
class TurnoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'hora_ida' => substr((string) $this->hora_ida, 0, 5),
            'hora_regresso' => substr((string) $this->hora_regresso, 0, 5),
            'ativo' => $this->ativo,
        ];
    }
}
