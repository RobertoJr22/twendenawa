<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Rota extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'rotas';

    protected $fillable = ['escola_id', 'nome', 'descricao', 'ativo'];

    protected function casts(): array
    {
        return ['ativo' => 'boolean'];
    }

    public function escola(): BelongsTo
    {
        return $this->belongsTo(Escola::class);
    }

    /** Paragens pela ordem do percurso. */
    public function paragens(): HasMany
    {
        return $this->hasMany(Paragem::class)->orderBy('ordem');
    }

    public function matriculas(): HasMany
    {
        return $this->hasMany(Matricula::class);
    }
}
