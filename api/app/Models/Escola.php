<?php

namespace App\Models;

use App\Enums\EstadoLigacao;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Escola extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'escolas';

    /** Valores por omissão no modelo (iguais aos da BD), para estarem disponíveis logo após create(). */
    protected $attributes = ['ativo' => true];

    protected $fillable = [
        'nome', 'nif', 'email', 'telefone', 'bairro_id', 'morada',
        'latitude', 'longitude', 'foto', 'ativo',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'ativo' => 'boolean',
        ];
    }

    public function bairro(): BelongsTo
    {
        return $this->belongsTo(Bairro::class);
    }

    public function gestores(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'escola_gestores')
            ->using(EscolaGestor::class)
            ->withPivot('cargo')
            ->withTimestamps();
    }

    public function turnos(): HasMany
    {
        return $this->hasMany(Turno::class);
    }

    public function veiculos(): HasMany
    {
        return $this->hasMany(Veiculo::class);
    }

    public function rotas(): HasMany
    {
        return $this->hasMany(Rota::class);
    }

    /** Todas as ligações com motoristas (qualquer estado). */
    public function ligacoesMotoristas(): HasMany
    {
        return $this->hasMany(EscolaMotorista::class);
    }

    /** Motoristas com ligação aceite. */
    public function motoristas(): BelongsToMany
    {
        return $this->belongsToMany(Motorista::class, 'escola_motoristas')
            ->wherePivot('estado', EstadoLigacao::Aceite->value)
            ->withTimestamps();
    }

    public function matriculas(): HasMany
    {
        return $this->hasMany(Matricula::class);
    }

    public function atribuicoes(): HasMany
    {
        return $this->hasMany(Atribuicao::class);
    }

    public function viagens(): HasMany
    {
        return $this->hasMany(Viagem::class);
    }

    /** Rotas aninhadas /escolas/{escola}/...: o plural em inglês daria "atribuicaos", "viagems". */
    protected function childRouteBindingRelationshipName($childType): string
    {
        return match ($childType) {
            'atribuicao' => 'atribuicoes',
            'viagem' => 'viagens',
            default => parent::childRouteBindingRelationshipName($childType),
        };
    }
}
