<?php

use App\Http\Controllers\Api\V1\Encarregado\EstudanteController;
use Illuminate\Support\Facades\Route;

/*
| Área do encarregado de educação — /api/v1/encarregado/...
*/

Route::prefix('encarregado')->name('encarregado.')
    ->middleware(['auth:sanctum', 'conta.activa', 'papel:encarregado'])
    ->group(function () {
        Route::get('estudantes', [EstudanteController::class, 'index'])->name('estudantes.index');
        Route::post('estudantes', [EstudanteController::class, 'store'])->name('estudantes.store');
    });
