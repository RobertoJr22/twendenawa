<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Presença de um estudante numa viagem: quando entrou, quando saiu, ou se faltou. */
class Embarque extends Model
{
    use HasFactory;

    protected $table = 'embarques';

    protected $fillable = ['viagem_id', 'estudante_id', 'paragem_id', 'embarcou_em', 'desembarcou_em', 'ausente'];

    protected function casts(): array
    {
        return [
            'embarcou_em' => 'datetime',
            'desembarcou_em' => 'datetime',
            'ausente' => 'boolean',
        ];
    }

    public function viagem(): BelongsTo
    {
        return $this->belongsTo(Viagem::class);
    }

    public function estudante(): BelongsTo
    {
        return $this->belongsTo(Estudante::class);
    }

    public function paragem(): BelongsTo
    {
        return $this->belongsTo(Paragem::class);
    }

    public function estaABordo(): bool
    {
        return $this->embarcou_em !== null && $this->desembarcou_em === null;
    }
}
