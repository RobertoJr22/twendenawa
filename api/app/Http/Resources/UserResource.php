<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Dados completos de um utilizador. Usar só para o próprio utilizador ou
 * para quem tem direito (admin/escola); para terceiros há um recurso público.
 *
 * @mixin User
 */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'username' => $this->username,
            'email' => $this->email,
            'telefone' => $this->telefone,
            'papel' => $this->papel->value,
            'papel_rotulo' => $this->papel->rotulo(),
            'foto' => $this->foto,
            'ativo' => $this->ativo,
            'pode_iniciar_sessao' => $this->podeIniciarSessao(),
            'motorista' => new MotoristaResource($this->whenLoaded('motorista')),
            'estudante' => new EstudanteResource($this->whenLoaded('estudante')),
            'encarregado' => new EncarregadoResource($this->whenLoaded('encarregado')),
            'escola' => $this->when(
                $this->relationLoaded('gestao') && $this->gestao?->relationLoaded('escola'),
                fn () => new EscolaResumoResource($this->gestao?->escola),
            ),
            'criado_em' => $this->created_at?->toIso8601String(),
        ];
    }
}
