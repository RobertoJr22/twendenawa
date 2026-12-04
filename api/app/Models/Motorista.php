<?php

namespace App\Models;

use App\Enums\Sexo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Motorista extends Model
{
    use HasFactory;

    protected $table = 'motoristas';

    protected $fillable = [
        'user_id', 'data_nascimento', 'bi', 'sexo', 'endereco', 'carta_numero', 'carta_validade',
    ];

    protected function casts(): array
    {
        return [
            'data_nascimento' => 'date',
            'carta_validade' => 'date',
            'sexo' => Sexo::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ligacoesEscolas(): HasMany
    {
        return $this->hasMany(EscolaMotorista::class);
    }

    /** A ligação aceite com uma escola (no máximo uma). */
    public function ligacaoActiva(): HasOne
    {
        return $this->hasOne(EscolaMotorista::class)->aceites()->latestOfMany();
    }

    public function atribuicoes(): HasMany
    {
        return $this->hasMany(Atribuicao::class);
    }

    /** A atribuição em vigor (veículo + rota + turno), se existir. */
    public function atribuicaoActiva(): HasOne
    {
        return $this->hasOne(Atribuicao::class)->activas()->latestOfMany();
    }

    public function viagens(): HasMany
    {
        return $this->hasMany(Viagem::class);
    }
}
