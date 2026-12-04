<?php

namespace App\Models;

use App\Models\Concerns\TemEstadoDeLigacao;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Ligação escola ↔ estudante, com a rota, paragem e turno do transporte. */
class Matricula extends Model
{
    use HasFactory, TemEstadoDeLigacao;

    protected $table = 'matriculas';

    protected $fillable = ['escola_id', 'estudante_id', 'rota_id', 'paragem_id', 'turno_id'];

    public function escola(): BelongsTo
    {
        return $this->belongsTo(Escola::class);
    }

    public function estudante(): BelongsTo
    {
        return $this->belongsTo(Estudante::class);
    }

    public function rota(): BelongsTo
    {
        return $this->belongsTo(Rota::class);
    }

    public function paragem(): BelongsTo
    {
        return $this->belongsTo(Paragem::class);
    }

    public function turno(): BelongsTo
    {
        return $this->belongsTo(Turno::class);
    }
}
