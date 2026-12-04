<?php

use App\Http\Controllers\Api\V1\Escola\AtribuicaoController;
use App\Http\Controllers\Api\V1\Escola\EscolaController;
use App\Http\Controllers\Api\V1\Escola\GestorController;
use App\Http\Controllers\Api\V1\Escola\MatriculaController;
use App\Http\Controllers\Api\V1\Escola\MotoristaController;
use App\Http\Controllers\Api\V1\Escola\PainelController;
use App\Http\Controllers\Api\V1\Escola\ParagemController;
use App\Http\Controllers\Api\V1\Escola\RotaController;
use App\Http\Controllers\Api\V1\Escola\TurnoController;
use App\Http\Controllers\Api\V1\Escola\VeiculoController;
use App\Http\Controllers\Api\V1\Escola\ViagemController;
use Illuminate\Support\Facades\Route;

/*
| Gestão de uma escola — /api/v1/escolas/{escola}/...
| Admin ou gestor da própria escola (EscolaPolicy::gerir). Os recursos filhos
| são procurados só dentro da escola (scopeBindings): o id de outra escola dá 404.
*/

Route::prefix('escolas/{escola}')->name('escolas.')
    ->middleware(['auth:sanctum', 'conta.activa', 'can:gerir,escola'])
    ->scopeBindings()
    ->group(function () {
        Route::get('/', [EscolaController::class, 'show'])->name('show');
        Route::patch('/', [EscolaController::class, 'update'])->name('update');

        Route::get('gestores', [GestorController::class, 'index'])->name('gestores.index');
        Route::post('gestores', [GestorController::class, 'store'])->name('gestores.store');
        Route::delete('gestores/{gestor}', [GestorController::class, 'destroy'])
            ->withoutScopedBindings()->name('gestores.destroy');

        Route::get('painel', PainelController::class)->name('painel');

        Route::get('atribuicoes', [AtribuicaoController::class, 'index'])->name('atribuicoes.index');
        Route::post('atribuicoes', [AtribuicaoController::class, 'store'])->name('atribuicoes.store');
        Route::get('atribuicoes/{atribuicao}', [AtribuicaoController::class, 'show'])->name('atribuicoes.show');
        Route::post('atribuicoes/{atribuicao}/terminar', [AtribuicaoController::class, 'terminar'])->name('atribuicoes.terminar');

        Route::get('viagens', [ViagemController::class, 'index'])->name('viagens.index');
        Route::get('viagens/{viagem}', [ViagemController::class, 'show'])->name('viagens.show');
        Route::get('viagens/{viagem}/trajecto', [ViagemController::class, 'trajecto'])->name('viagens.trajecto');

        Route::get('motoristas', [MotoristaController::class, 'index'])->name('motoristas.index');
        Route::get('matriculas', [MatriculaController::class, 'index'])->name('matriculas.index');
        Route::patch('matriculas/{matricula}', [MatriculaController::class, 'update'])->name('matriculas.update');

        Route::apiResource('turnos', TurnoController::class);
        Route::apiResource('rotas', RotaController::class);
        Route::apiResource('veiculos', VeiculoController::class);

        Route::post('rotas/{rota}/paragens/ordenar', [ParagemController::class, 'ordenar'])->name('rotas.paragens.ordenar');
        Route::apiResource('rotas.paragens', ParagemController::class)
            ->parameters(['paragens' => 'paragem'])
            ->except('show');
    });
