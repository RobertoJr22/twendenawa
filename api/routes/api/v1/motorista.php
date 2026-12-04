<?php

use App\Http\Controllers\Api\V1\Motorista\EmbarqueController;
use App\Http\Controllers\Api\V1\Motorista\PosicaoController;
use App\Http\Controllers\Api\V1\Motorista\ViagemController;
use Illuminate\Support\Facades\Route;

/*
| Área do motorista — /api/v1/motorista/...
*/

Route::prefix('motorista')->name('motorista.')
    ->middleware(['auth:sanctum', 'conta.activa', 'papel:motorista'])
    ->group(function () {
        Route::get('atribuicao', [ViagemController::class, 'atribuicao'])->name('atribuicao');
        Route::get('viagem-actual', [ViagemController::class, 'actual'])->name('viagem-actual');

        Route::get('viagens', [ViagemController::class, 'index'])->name('viagens.index');
        Route::post('viagens', [ViagemController::class, 'store'])->name('viagens.store');
        Route::get('viagens/{viagem}', [ViagemController::class, 'show'])->name('viagens.show');
        Route::post('viagens/{viagem}/iniciar', [ViagemController::class, 'iniciar'])->name('viagens.iniciar');
        Route::post('viagens/{viagem}/terminar', [ViagemController::class, 'terminar'])->name('viagens.terminar');
        Route::post('viagens/{viagem}/cancelar', [ViagemController::class, 'cancelar'])->name('viagens.cancelar');

        Route::post('viagens/{viagem}/embarques', [EmbarqueController::class, 'store'])->name('viagens.embarques');
        Route::post('viagens/{viagem}/ocorrencias', [EmbarqueController::class, 'ocorrencia'])->name('viagens.ocorrencias');

        // A app envia a posição a cada poucos segundos: limite generoso, mas com limite.
        Route::post('viagens/{viagem}/posicoes', [PosicaoController::class, 'store'])
            ->middleware('throttle:120,1')->name('viagens.posicoes');
    });
