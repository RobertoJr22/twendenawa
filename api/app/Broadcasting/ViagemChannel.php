<?php

namespace App\Broadcasting;

use App\Enums\Papel;
use App\Models\User;
use App\Models\Viagem;
use App\Support\EstudantesEsperados;
use App\Support\PartesDaLigacao;

/**
 * Canal privado viagem.{id}: posição do veículo e estado da viagem.
 * Entram a escola da viagem, o motorista e quem fala por um estudante dessa
 * rota/turno (o próprio estudante ou os seus encarregados), só enquanto a viagem
 * está aberta. Os embarques não passam aqui (cada família só vê os seus, pelas notificações).
 */
class ViagemChannel
{
    public function join(User $user, Viagem $viagem): bool
    {
        if ($user->temPapel(Papel::GestorEscola)) {
            return $user->geresEscola($viagem->escola_id);
        }

        if ($user->temPapel(Papel::Motorista)) {
            return $user->motorista?->id === $viagem->motorista_id;
        }

        if (! $viagem->estado->estaActiva()) {
            return false;
        }

        return EstudantesEsperados::matriculas($viagem)
            ->pluck('estudante_id')
            ->contains(fn (int $id) => PartesDaLigacao::falaPeloEstudante($user, $id));
    }
}
