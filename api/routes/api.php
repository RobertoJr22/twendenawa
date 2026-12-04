<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Twendenawa — v1
|--------------------------------------------------------------------------
| Todas as rotas ficam em /api/v1. Cada grupo de utilizadores tem o seu
| ficheiro em routes/api/v1/ (auth, admin, escola, motorista, estudante,
| encarregado, comum), para a API crescer de forma organizada.
*/

Route::prefix('v1')->name('v1.')->group(function () {
    Route::get('estado', fn () => response()->json([
        'data' => [
            'app' => config('app.name'),
            'versao' => 'v1',
            'hora' => now()->toIso8601String(),
        ],
    ]))->name('estado');

    foreach (glob(__DIR__.'/api/v1/*.php') as $ficheiro) {
        require $ficheiro;
    }
});
