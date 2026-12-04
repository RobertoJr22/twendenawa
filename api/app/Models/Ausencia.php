<?php

namespace App\Models;

use App\Enums\TipoAusencia;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Aviso de que o estudante não vai num dia (ida, regresso ou o dia todo). */
class Ausencia extends Model
{
    use HasFactory;

    protected $table = 'ausencias';

    protected $fillable = ['estudante_id', 'data', 'tipo', 'motivo', 'criado_por_id'];

    protected function casts(): array
    {
        return ['data' => 'date', 'tipo' => TipoAusencia::class];
    }

    public function estudante(): BelongsTo
    {
        return $this->belongsTo(Estudante::class);
    }

    public function criadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'criado_por_id');
    }
}
