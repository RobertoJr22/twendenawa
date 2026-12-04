<?php

namespace App\Models;

use App\Enums\EstadoViagem;
use App\Enums\TipoViagem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Uma ida (casa → escola) ou um regresso (escola → casa), num dia. */
class Viagem extends Model
{
    use HasFactory;

    protected $table = 'viagens';

    protected $fillable = [
        'escola_id', 'atribuicao_id', 'motorista_id', 'veiculo_id', 'rota_id', 'turno_id',
        'tipo', 'data', 'estado', 'iniciada_em', 'terminada_em',
    ];

    protected function casts(): array
    {
        return [
            'tipo' => TipoViagem::class,
            'estado' => EstadoViagem::class,
            'data' => 'date',
            'iniciada_em' => 'datetime',
            'terminada_em' => 'datetime',
        ];
    }

    /** Em preparação ou em curso. */
    public function scopeActivas(Builder $query): Builder
    {
        return $query->whereIn('estado', [EstadoViagem::Preparacao, EstadoViagem::EmCurso]);
    }

    public function escola(): BelongsTo
    {
        return $this->belongsTo(Escola::class);
    }

    public function atribuicao(): BelongsTo
    {
        return $this->belongsTo(Atribuicao::class);
    }

    public function motorista(): BelongsTo
    {
        return $this->belongsTo(Motorista::class);
    }

    public function veiculo(): BelongsTo
    {
        return $this->belongsTo(Veiculo::class);
    }

    public function rota(): BelongsTo
    {
        return $this->belongsTo(Rota::class);
    }

    public function turno(): BelongsTo
    {
        return $this->belongsTo(Turno::class);
    }

    public function embarques(): HasMany
    {
        return $this->hasMany(Embarque::class);
    }

    public function ocorrencias(): HasMany
    {
        return $this->hasMany(Ocorrencia::class);
    }

    public function posicoes(): HasMany
    {
        return $this->hasMany(Posicao::class);
    }

    public function ultimaPosicao(): HasOne
    {
        return $this->hasOne(Posicao::class)->latestOfMany('registada_em');
    }
}
