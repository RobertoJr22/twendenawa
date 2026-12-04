<?php

use App\Http\Controllers\Api\V1\Admin\CatalogoController;
use App\Http\Controllers\Api\V1\Admin\EscolaController;
use App\Http\Controllers\Api\V1\Admin\UtilizadorController;
use Illuminate\Support\Facades\Route;

/*
| Administração da plataforma — /api/v1/admin/...
*/

Route::prefix('admin')->name('admin.')
    ->middleware(['auth:sanctum', 'conta.activa', 'papel:admin'])
    ->group(function () {
        Route::get('escolas', [EscolaController::class, 'index'])->name('escolas.index');
        Route::post('escolas', [EscolaController::class, 'store'])->name('escolas.store');
        Route::post('escolas/{escola}/desactivar', [EscolaController::class, 'desactivar'])->name('escolas.desactivar');
        Route::post('escolas/{escola}/activar', [EscolaController::class, 'activar'])->name('escolas.activar');

        Route::get('utilizadores', [UtilizadorController::class, 'index'])->name('utilizadores.index');
        Route::get('utilizadores/{utilizador}', [UtilizadorController::class, 'show'])->name('utilizadores.show');
        Route::patch('utilizadores/{utilizador}/estado', [UtilizadorController::class, 'alterarEstado'])->name('utilizadores.estado');

        Route::post('catalogo/{tipo}', [CatalogoController::class, 'store'])->name('catalogo.store');
        Route::patch('catalogo/{tipo}/{id}', [CatalogoController::class, 'update'])->whereNumber('id')->name('catalogo.update');
        Route::delete('catalogo/{tipo}/{id}', [CatalogoController::class, 'destroy'])->whereNumber('id')->name('catalogo.destroy');
    });
