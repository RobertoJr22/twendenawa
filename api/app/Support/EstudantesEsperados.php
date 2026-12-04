<?php

namespace App\Support;

use App\Enums\EstadoLigacao;
use App\Enums\TipoAusencia;
use App\Enums\TipoViagem;
use App\Models\Ausencia;
use App\Models\Embarque;
use App\Models\Matricula;
use App\Models\Viagem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Os estudantes que uma viagem deve transportar: matrículas aceites na escola
 * com a mesma rota e turno. Para cada um junta o embarque (se já houver) e o
 * aviso de ausência para esse dia e sentido.
 */
class EstudantesEsperados
{
    public static function matriculas(Viagem $viagem): Builder
    {
        return Matricula::query()
            ->where('escola_id', $viagem->escola_id)
            ->where('rota_id', $viagem->rota_id)
            ->where('turno_id', $viagem->turno_id)
            ->where('estado', EstadoLigacao::Aceite);
    }

    /** @return Collection<int, array{matricula: Matricula, embarque: ?Embarque, ausencia: ?Ausencia}> */
    public static function lista(Viagem $viagem): Collection
    {
        $matriculas = static::matriculas($viagem)->with(['estudante.user', 'paragem'])->get();
        $estudanteIds = $matriculas->pluck('estudante_id');

        $embarques = $viagem->embarques()->whereIn('estudante_id', $estudanteIds)->get()->keyBy('estudante_id');
        $ausencias = static::ausencias($viagem)->whereIn('estudante_id', $estudanteIds)->get()->keyBy('estudante_id');

        return $matriculas
            ->map(fn (Matricula $m) => [
                'matricula' => $m,
                'embarque' => $embarques->get($m->estudante_id),
                'ausencia' => $ausencias->get($m->estudante_id),
            ])
            ->sortBy(fn ($e) => [$e['matricula']->paragem?->ordem ?? PHP_INT_MAX, $e['matricula']->estudante->user->nome])
            ->values();
    }

    public static function esperado(Viagem $viagem, int $estudanteId): ?Matricula
    {
        return static::matriculas($viagem)->where('estudante_id', $estudanteId)->first();
    }

    /** Avisos de ausência que valem para esta viagem (o sentido certo ou o dia todo). */
    public static function ausencias(Viagem $viagem): Builder
    {
        $tipo = $viagem->tipo === TipoViagem::Ida ? TipoAusencia::Ida : TipoAusencia::Regresso;

        return Ausencia::query()
            ->whereDate('data', $viagem->data)
            ->whereIn('tipo', [$tipo, TipoAusencia::DiaTodo]);
    }
}
