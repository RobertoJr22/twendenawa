<?php

namespace App\Actions\Admin;

use App\Models\Escola;
use Illuminate\Support\Facades\DB;

/**
 * Activa ou desactiva uma escola. Os gestores acompanham o estado da escola;
 * ao desactivar, as sessões abertas deles são terminadas.
 */
class AlterarEstadoEscola
{
    public function executar(Escola $escola, bool $ativo): Escola
    {
        DB::transaction(function () use ($escola, $ativo) {
            $escola->update(['ativo' => $ativo]);

            foreach ($escola->gestores as $gestor) {
                $gestor->update(['ativo' => $ativo]);
                if (! $ativo) {
                    $gestor->tokens()->delete();
                }
            }
        });

        return $escola->refresh();
    }
}
