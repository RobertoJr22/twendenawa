<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Paragem extends Model
{
    use HasFactory;

    protected $table = 'paragens';

    protected $fillable = ['rota_id', 'ordem', 'nome', 'latitude', 'longitude'];

    protected function casts(): array
    {
        return ['ordem' => 'integer', 'latitude' => 'float', 'longitude' => 'float'];
    }

    public function rota(): BelongsTo
    {
        return $this->belongsTo(Rota::class);
    }
}
