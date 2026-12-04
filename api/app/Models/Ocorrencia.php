<?php

namespace App\Models;

use App\Enums\CategoriaOcorrencia;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Relatório de eventualidade escrito pelo motorista durante a viagem. */
class Ocorrencia extends Model
{
    use HasFactory;

    protected $table = 'ocorrencias';

    protected $fillable = ['viagem_id', 'motorista_id', 'categoria', 'descricao'];

    protected function casts(): array
    {
        return ['categoria' => CategoriaOcorrencia::class];
    }

    public function viagem(): BelongsTo
    {
        return $this->belongsTo(Viagem::class);
    }

    public function motorista(): BelongsTo
    {
        return $this->belongsTo(Motorista::class);
    }
}
