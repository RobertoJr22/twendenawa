<?php

namespace App\Models;

use App\Enums\EstadoLigacao;
use App\Enums\Sexo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Encarregado extends Model
{
    use HasFactory;

    protected $table = 'encarregados';

    protected $fillable = ['user_id', 'data_nascimento', 'bi', 'sexo', 'endereco'];

    protected function casts(): array
    {
        return ['data_nascimento' => 'date', 'sexo' => Sexo::class];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ligacoes(): HasMany
    {
        return $this->hasMany(EncarregadoEstudante::class);
    }

    /** Estudantes com ligação aceite. */
    public function estudantes(): BelongsToMany
    {
        return $this->belongsToMany(Estudante::class, 'encarregado_estudante')
            ->wherePivot('estado', EstadoLigacao::Aceite->value)
            ->withPivot('parentesco')
            ->withTimestamps();
    }
}
