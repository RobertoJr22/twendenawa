<?php

namespace App\Models;

use App\Enums\EstadoLigacao;
use App\Enums\Sexo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Estudante extends Model
{
    use HasFactory;

    protected $table = 'estudantes';

    protected $fillable = ['user_id', 'data_nascimento', 'sexo', 'endereco', 'criado_por_id'];

    protected function casts(): array
    {
        return ['data_nascimento' => 'date', 'sexo' => Sexo::class];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function criadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'criado_por_id');
    }

    public function matriculas(): HasMany
    {
        return $this->hasMany(Matricula::class);
    }

    /** A matrícula aceite (no máximo uma escola de cada vez). */
    public function matriculaActiva(): HasOne
    {
        return $this->hasOne(Matricula::class)->aceites()->latestOfMany();
    }

    public function ligacoesEncarregados(): HasMany
    {
        return $this->hasMany(EncarregadoEstudante::class);
    }

    /** Encarregados com ligação aceite. */
    public function encarregados(): BelongsToMany
    {
        return $this->belongsToMany(Encarregado::class, 'encarregado_estudante')
            ->wherePivot('estado', EstadoLigacao::Aceite->value)
            ->withPivot('parentesco')
            ->withTimestamps();
    }

    public function embarques(): HasMany
    {
        return $this->hasMany(Embarque::class);
    }

    public function ausencias(): HasMany
    {
        return $this->hasMany(Ausencia::class);
    }
}
