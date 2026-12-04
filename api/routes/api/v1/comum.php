<?php

use App\Http\Controllers\Api\V1\Comum\CatalogoController;
use Illuminate\Support\Facades\Route;

/*
| Catálogos públicos — /api/v1/catalogo/...
*/

Route::prefix('catalogo')->name('catalogo.')->middleware('throttle:60,1')->group(function () {
    Route::get('municipios', [CatalogoController::class, 'municipios'])->name('municipios');
    Route::get('municipios/{municipio}/distritos', [CatalogoController::class, 'distritos'])->name('distritos');
    Route::get('distritos/{distrito}/bairros', [CatalogoController::class, 'bairros'])->name('bairros');
    Route::get('marcas', [CatalogoController::class, 'marcas'])->name('marcas');
    Route::get('marcas/{marca}/modelos', [CatalogoController::class, 'modelos'])->name('modelos');
});
