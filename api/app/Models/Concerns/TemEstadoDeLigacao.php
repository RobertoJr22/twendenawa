<?php

namespace App\Models\Concerns;

use App\Enums\EstadoLigacao;
use App\Enums\ParteLigacao;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Comportamento comum às três ligações (escola↔motorista, matrícula escola↔estudante,
 * encarregado↔estudante), que funcionam como um pedido de amizade.
 *
 * Colunas esperadas: estado, solicitado_por, solicitado_por_user_id, respondido_em, terminado_em.
 */
trait TemEstadoDeLigacao
{
    public function initializeTemEstadoDeLigacao(): void
    {
        $this->mergeCasts([
            'estado' => EstadoLigacao::class,
            'solicitado_por' => ParteLigacao::class,
            'respondido_em' => 'datetime',
            'terminado_em' => 'datetime',
        ]);
        $this->mergeFillable([
            'estado', 'solicitado_por', 'solicitado_por_user_id', 'respondido_em', 'terminado_em',
        ]);
    }

    public function solicitante(): BelongsTo
    {
        return $this->belongsTo(User::class, 'solicitado_por_user_id');
    }

    public function scopePendentes(Builder $query): Builder
    {
        return $query->where('estado', EstadoLigacao::Pendente);
    }

    public function scopeAceites(Builder $query): Builder
    {
        return $query->where('estado', EstadoLigacao::Aceite);
    }

    /** Pendentes ou aceites: as que impedem um novo pedido igual. */
    public function scopeAbertas(Builder $query): Builder
    {
        return $query->whereIn('estado', EstadoLigacao::abertos());
    }

    public function estaAceite(): bool
    {
        return $this->estado === EstadoLigacao::Aceite;
    }

    public function estaPendente(): bool
    {
        return $this->estado === EstadoLigacao::Pendente;
    }
}
