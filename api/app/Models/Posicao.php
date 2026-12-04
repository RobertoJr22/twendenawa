<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Ponto GPS do trajecto de uma viagem. */
class Posicao extends Model
{
    use HasFactory;

    protected $table = 'posicoes';

    public $timestamps = false;

    protected $fillable = ['viagem_id', 'latitude', 'longitude', 'velocidade', 'precisao', 'registada_em'];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'velocidade' => 'float',
            'precisao' => 'float',
            'registada_em' => 'datetime',
        ];
    }

    public function viagem(): BelongsTo
    {
        return $this->belongsTo(Viagem::class);
    }
}
