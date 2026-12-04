<?php

namespace App\Http\Resources;

use App\Models\Paragem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Paragem */
class ParagemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ordem' => $this->ordem,
            'nome' => $this->nome,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
        ];
    }
}
