<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Motorista + veículo + rota + turno, definido pela escola. Sem "fim" está em vigor. */
class Atribuicao extends Model
{
    use HasFactory;

    protected $table = 'atribuicoes';

    protected $fillable = ['escola_id', 'motorista_id', 'veiculo_id', 'rota_id', 'turno_id', 'inicio', 'fim'];

    protected function casts(): array
    {
        return ['inicio' => 'date', 'fim' => 'date'];
    }

    public function scopeActivas(Builder $query): Builder
    {
        return $query->whereNull('fim');
    }

    public function escola(): BelongsTo
    {
        return $this->belongsTo(Escola::class);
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

    public function viagens(): HasMany
    {
        return $this->hasMany(Viagem::class);
    }
}
