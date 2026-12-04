<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * O que qualquer utilizador pode ver de outro (pesquisa, ligações):
 * nunca email, telefone, BI ou outros dados pessoais.
 *
 * @mixin User
 */
class UtilizadorPublicoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'username' => $this->username,
            'papel' => $this->papel->value,
            'papel_rotulo' => $this->papel->rotulo(),
            'foto' => $this->foto,
        ];
    }
}
