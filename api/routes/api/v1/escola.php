<?php

use App\Http\Controllers\Api\V1\Escola\EscolaController;
use App\Http\Controllers\Api\V1\Escola\GestorController;
use App\Http\Controllers\Api\V1\Escola\MatriculaController;
use App\Http\Controllers\Api\V1\Escola\MotoristaController;
use App\Http\Controllers\Api\V1\Escola\ParagemController;
use App\Http\Controllers\Api\V1\Escola\RotaController;
use App\Http\Controllers\Api\V1\Escola\TurnoController;
use App\Http\Controllers\Api\V1\Escola\VeiculoController;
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
