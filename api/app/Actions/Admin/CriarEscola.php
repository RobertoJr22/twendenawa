<?php

namespace App\Actions\Admin;

use App\Actions\Escola\CriarGestor;
use App\Models\Escola;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/** Cria a escola e o seu primeiro gestor numa só transacção. */
class CriarEscola
{
    public function __construct(private CriarGestor $criarGestor) {}

    public function executar(array $dados): Escola
    {
        return DB::transaction(function () use ($dados) {
            $escola = Escola::create(Arr::except($dados, ['gestor']));
            $this->criarGestor->executar($escola, $dados['gestor']);

            return $escola;
        });
    }
}
