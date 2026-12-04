<?php

use App\Http\Controllers\Api\V1\Comum\AcompanhamentoController;
use App\Http\Controllers\Api\V1\Encarregado\EstudanteController;
use Illuminate\Support\Facades\Route;

/*
| Área do encarregado de educação — /api/v1/encarregado/...
| Só sobre estudantes a cargo (ligação aceite); os outros dão 404.
*/

Route::prefix('encarregado')->name('encarregado.')
    ->middleware(['auth:sanctum', 'conta.activa', 'papel:encarregado'])
    ->group(function () {
        Route::get('estudantes', [EstudanteController::class, 'index'])->name('estudantes.index');
        Route::post('estudantes', [EstudanteController::class, 'store'])->name('estudantes.store');

        Route::prefix('estudantes/{estudante}')->name('estudantes.')->group(function () {
            Route::get('viagem-actual', [AcompanhamentoController::class, 'viagemActual'])->name('viagem-actual');
            Route::get('viagens', [AcompanhamentoController::class, 'historico'])->name('viagens');
            Route::get('ausencias', [AcompanhamentoController::class, 'ausencias'])->name('ausencias.index');
            Route::post('ausencias', [AcompanhamentoController::class, 'avisarAusencia'])->name('ausencias.store');
        });

        Route::delete('ausencias/{ausencia}', [AcompanhamentoController::class, 'retirarAusencia'])->name('ausencias.destroy');
    });
