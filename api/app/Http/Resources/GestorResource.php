<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Gestor de uma escola (utilizador + cargo). @mixin User */
class GestorResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'username' => $this->username,
            'email' => $this->email,
            'telefone' => $this->telefone,
            'ativo' => $this->ativo,
            'cargo' => $this->pivot?->cargo ?? $this->gestao?->cargo,
        ];
    }
}
