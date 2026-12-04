<?php

namespace App\Actions\Escola;

use App\Models\Paragem;
use App\Models\Rota;
use Illuminate\Support\Facades\DB;

/**
 * Grava a ordem das paragens de uma rota (1, 2, 3…) pela sequência de ids dada.
 * Como (rota_id, ordem) é único, primeiro afastam-se todas para valores temporários.
 */
class OrdenarParagens
{
    /** @param  list<int>  $ids */
    public function executar(Rota $rota, array $ids): void
    {
        DB::transaction(function () use ($rota, $ids) {
            Paragem::where('rota_id', $rota->id)->update(['ordem' => DB::raw('ordem + 10000')]);

            foreach (array_values($ids) as $i => $id) {
                Paragem::where('rota_id', $rota->id)->whereKey($id)->update(['ordem' => $i + 1]);
            }
        });
    }

    /** Ids das paragens da rota pela ordem actual. */
    public function idsActuais(Rota $rota): array
    {
        return $rota->paragens()->pluck('id')->all();
    }
}
