<?php

namespace App\Actions\Escola;

use App\Models\Escola;
use App\Models\Rota;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/** Cria uma rota e, se vierem, as suas paragens pela ordem dada. */
class CriarRota
{
    public function executar(Escola $escola, array $dados): Rota
    {
        return DB::transaction(function () use ($escola, $dados) {
            $rota = $escola->rotas()->create(Arr::except($dados, ['paragens']));

            foreach (array_values($dados['paragens'] ?? []) as $i => $paragem) {
                $rota->paragens()->create([
                    'ordem' => $i + 1,
                    'nome' => $paragem['nome'],
                    'latitude' => $paragem['latitude'],
                    'longitude' => $paragem['longitude'],
                ]);
            }

            return $rota;
        });
    }
}
