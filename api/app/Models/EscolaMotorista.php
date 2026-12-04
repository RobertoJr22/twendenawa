<?php

namespace App\Models;

use App\Models\Concerns\TemEstadoDeLigacao;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Ligação escola ↔ motorista ("pedido de amizade"). */
class EscolaMotorista extends Model
{
    use HasFactory, TemEstadoDeLigacao;

    protected $table = 'escola_motoristas';

    protected $fillable = ['escola_id', 'motorista_id'];

    public function escola(): BelongsTo
    {
        return $this->belongsTo(Escola::class);
    }

    public function motorista(): BelongsTo
    {
        return $this->belongsTo(Motorista::class);
    }
}
