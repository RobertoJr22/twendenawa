<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

/** Ligação de um utilizador (gestor) à escola que gere. */
class EscolaGestor extends Pivot
{
    protected $table = 'escola_gestores';

    public $incrementing = true;

    protected $fillable = ['escola_id', 'user_id', 'cargo'];

    public function escola(): BelongsTo
    {
        return $this->belongsTo(Escola::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
