<?php

namespace App\Http\Resources;

use App\Models\EscolaMotorista;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Um motorista visto pela escola a que está ligado: aqui a escola vê os dados
 * profissionais (carta, contacto), que não são públicos.
 *
 * @mixin EscolaMotorista
 */
class MotoristaDaEscolaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $motorista = $this->motorista;
        $user = $motorista->user;
        $atribuicao = $motorista->relationLoaded('atribuicaoActiva') ? $motorista->atribuicaoActiva : null;

        return [
            'ligacao_id' => $this->id,
            'ligado_desde' => $this->respondido_em?->toIso8601String(),
            'motorista_id' => $motorista->id,
            'utilizador' => new UtilizadorPublicoResource($user),
            'telefone' => $user->telefone,
            'email' => $user->email,
            'carta_numero' => $motorista->carta_numero,
            'carta_validade' => $motorista->carta_validade?->toDateString(),
            'carta_expirada' => $motorista->carta_validade?->isPast() ?? false,
            'atribuicao' => $atribuicao ? [
                'id' => $atribuicao->id,
                'veiculo_id' => $atribuicao->veiculo_id,
                'rota_id' => $atribuicao->rota_id,
                'turno_id' => $atribuicao->turno_id,
                'inicio' => $atribuicao->inicio?->toDateString(),
            ] : null,
        ];
    }
}
