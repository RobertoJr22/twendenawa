<?php

use App\Http\Controllers\Api\V1\Comum\AcompanhamentoController;
use App\Http\Controllers\Api\V1\Estudante\PainelController;
use Illuminate\Support\Facades\Route;

/*
| Área do estudante (com login) — /api/v1/estudante/...
*/

Route::prefix('estudante')->name('estudante.')
    ->middleware(['auth:sanctum', 'conta.activa', 'papel:estudante'])
    ->group(function () {
        Route::get('painel', PainelController::class)->name('painel');
        Route::get('viagem-actual', [AcompanhamentoController::class, 'viagemActual'])->name('viagem-actual');
        Route::get('viagens', [AcompanhamentoController::class, 'historico'])->name('viagens');
        Route::get('ausencias', [AcompanhamentoController::class, 'ausencias'])->name('ausencias.index');
        Route::post('ausencias', [AcompanhamentoController::class, 'avisarAusencia'])->name('ausencias.store');
        Route::delete('ausencias/{ausencia}', [AcompanhamentoController::class, 'retirarAusencia'])->name('ausencias.destroy');
    });
