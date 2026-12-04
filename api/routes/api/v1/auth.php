<?php

use App\Http\Controllers\Api\V1\Auth\PerfilController;
use App\Http\Controllers\Api\V1\Auth\RegistoController;
use App\Http\Controllers\Api\V1\Auth\SessaoController;
use Illuminate\Support\Facades\Route;

/*
| Autenticação — /api/v1/auth/...
*/

Route::prefix('auth')->name('auth.')->group(function () {
    Route::post('registo', RegistoController::class)->middleware('throttle:10,1')->name('registo');
    Route::post('login', [SessaoController::class, 'store'])->name('login');

    Route::middleware(['auth:sanctum', 'conta.activa'])->group(function () {
        Route::post('logout', [SessaoController::class, 'destroy'])->name('logout');
        Route::get('eu', [PerfilController::class, 'show'])->name('eu');
        Route::patch('eu', [PerfilController::class, 'update'])->name('eu.actualizar');
        Route::put('eu/senha', [PerfilController::class, 'alterarSenha'])->name('eu.senha');
    });
});
