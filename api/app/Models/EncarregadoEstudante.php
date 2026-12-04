<?php

namespace App\Models;

use App\Models\Concerns\TemEstadoDeLigacao;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Ligação encarregado ↔ estudante ("pedido de amizade"). */
class EncarregadoEstudante extends Model
{
    use HasFactory, TemEstadoDeLigacao;

    protected $table = 'encarregado_estudante';

    protected $fillable = ['encarregado_id', 'estudante_id', 'parentesco'];

    public function encarregado(): BelongsTo
    {
        return $this->belongsTo(Encarregado::class);
    }

    public function estudante(): BelongsTo
    {
        return $this->belongsTo(Estudante::class);
    }
}
