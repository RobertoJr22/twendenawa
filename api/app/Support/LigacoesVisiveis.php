<?php

namespace App\Support;

use App\Enums\Papel;
use App\Enums\TipoLigacao;
use App\Models\EncarregadoEstudante;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** As ligações de um tipo que um utilizador pode ver (é parte ou fala por uma das partes). */
class LigacoesVisiveis
{
    public static function query(User $user, TipoLigacao $tipo): ?Builder
    {
        $q = $tipo->modelo()::query();

        return match ($user->papel) {
            Papel::GestorEscola => in_array($tipo, [TipoLigacao::EscolaMotorista, TipoLigacao::Matricula], true)
                && $user->escolaGeridaId()
                ? $q->where('escola_id', $user->escolaGeridaId())
                : null,

            Papel::Motorista => $tipo === TipoLigacao::EscolaMotorista && $user->motorista
                ? $q->where('motorista_id', $user->motorista->id)
                : null,

            Papel::Estudante => $tipo !== TipoLigacao::EscolaMotorista && $user->estudante
                ? $q->where('estudante_id', $user->estudante->id)
                : null,

            Papel::Encarregado => $user->encarregado ? static::doEncarregado($q, $user, $tipo) : null,

            default => null,
        };
    }

    private static function doEncarregado(Builder $q, User $user, TipoLigacao $tipo): ?Builder
    {
        $aCargo = EncarregadoEstudante::where('encarregado_id', $user->encarregado->id)
            ->aceites()
            ->select('estudante_id');

        return match ($tipo) {
            TipoLigacao::EscolaMotorista => null,
            // Matrículas dos estudantes a cargo
            TipoLigacao::Matricula => $q->whereIn('estudante_id', $aCargo),
            // As próprias + pedidos de outros encarregados para estudantes a cargo
            TipoLigacao::EncarregadoEstudante => $q->where(fn ($q) => $q
                ->where('encarregado_id', $user->encarregado->id)
                ->orWhereIn('estudante_id', $aCargo)),
        };
    }
}
