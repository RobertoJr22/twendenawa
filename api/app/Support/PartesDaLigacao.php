<?php

namespace App\Support;

use App\Enums\EstadoLigacao;
use App\Enums\Papel;
use App\Enums\ParteLigacao;
use App\Enums\TipoLigacao;
use App\Models\EncarregadoEstudante;
use App\Models\Estudante;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Quem fala por cada lado de uma ligação.
 *
 * - Escola: os gestores da escola (estando a escola activa).
 * - Motorista / Encarregado: o próprio utilizador.
 * - Estudante: o próprio estudante (se tiver login) ou qualquer encarregado
 *   com ligação aceite — é assim que se gere o estudante pequeno, sem conta.
 */
class PartesDaLigacao
{
    /** Lados que este utilizador representa nesta ligação. @return list<ParteLigacao> */
    public static function doUtilizador(User $user, Model $ligacao): array
    {
        $partes = [];
        foreach (TipoLigacao::doModelo($ligacao)->partes() as $parte) {
            if (static::representa($user, $ligacao, $parte)) {
                $partes[] = $parte;
            }
        }

        return $partes;
    }

    public static function representa(User $user, Model $ligacao, ParteLigacao $parte): bool
    {
        return match ($parte) {
            ParteLigacao::Escola => $user->temPapel(Papel::GestorEscola)
                && $user->geresEscola($ligacao->escola_id)
                && (bool) $ligacao->escola?->ativo,
            ParteLigacao::Motorista => $user->temPapel(Papel::Motorista)
                && $user->motorista?->id === $ligacao->motorista_id,
            ParteLigacao::Encarregado => $user->temPapel(Papel::Encarregado)
                && $user->encarregado?->id === $ligacao->encarregado_id,
            ParteLigacao::Estudante => static::falaPeloEstudante($user, $ligacao->estudante_id),
        };
    }

    /** O próprio estudante ou um encarregado com ligação aceite. */
    public static function falaPeloEstudante(User $user, int $estudanteId): bool
    {
        if ($user->temPapel(Papel::Estudante)) {
            return $user->estudante?->id === $estudanteId;
        }

        if ($user->temPapel(Papel::Encarregado) && $user->encarregado) {
            return EncarregadoEstudante::where('encarregado_id', $user->encarregado->id)
                ->where('estudante_id', $estudanteId)
                ->aceites()
                ->exists();
        }

        return false;
    }

    /** Utilizadores (activos) que recebem os avisos deste lado. @return Collection<int, User> */
    public static function utilizadores(Model $ligacao, ParteLigacao $parte): Collection
    {
        $users = match ($parte) {
            ParteLigacao::Escola => $ligacao->escola->gestores()->get(),
            ParteLigacao::Motorista => collect([$ligacao->motorista->user]),
            ParteLigacao::Encarregado => collect([$ligacao->encarregado->user]),
            ParteLigacao::Estudante => static::utilizadoresDoEstudante($ligacao->estudante),
        };

        return $users->filter(fn (?User $u) => $u && $u->ativo)->values();
    }

    /** Quem recebe os avisos sobre um estudante: ele (se tiver login) e os encarregados aceites. @return Collection<int, User> */
    public static function utilizadoresDoEstudante(Estudante $estudante): Collection
    {
        $encarregados = User::whereHas('encarregado.ligacoes', fn ($q) => $q
            ->where('estudante_id', $estudante->id)
            ->where('estado', EstadoLigacao::Aceite)
        )->get();

        // O estudante sem login não recebe avisos: recebem-nos os encarregados.
        return $estudante->user?->podeIniciarSessao()
            ? $encarregados->prepend($estudante->user)
            : $encarregados;
    }
}
