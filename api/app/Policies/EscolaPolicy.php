<?php

namespace App\Policies;

use App\Enums\Papel;
use App\Models\Escola;
use App\Models\User;

/**
 * Quem pode fazer o quê com uma escola.
 * - Admin: tudo.
 * - Gestor: ver e gerir só a sua própria escola.
 * Os recursos da escola (rotas, veículos, turnos…) usam a mesma regra através de gerir().
 */
class EscolaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->temPapel(Papel::Admin);
    }

    public function view(User $user, Escola $escola): bool
    {
        return $this->gerir($user, $escola);
    }

    public function create(User $user): bool
    {
        return $user->temPapel(Papel::Admin);
    }

    public function update(User $user, Escola $escola): bool
    {
        return $this->gerir($user, $escola);
    }

    /** Desactivar/arquivar a escola: só o admin. */
    public function delete(User $user, Escola $escola): bool
    {
        return $user->temPapel(Papel::Admin);
    }

    /**
     * Pode gerir a escola e tudo o que lhe pertence.
     * Um gestor de uma escola desactivada pelo admin deixa de poder gerir.
     */
    public function gerir(User $user, Escola $escola): bool
    {
        if ($user->temPapel(Papel::Admin)) {
            return true;
        }

        return $escola->ativo && $user->geresEscola($escola->id);
    }
}
