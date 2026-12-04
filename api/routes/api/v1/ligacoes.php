<?php

use App\Actions\Ligacoes\MudarEstadoLigacao;
use App\Enums\TipoLigacao;
use App\Http\Controllers\Api\V1\Comum\LigacaoController;
use App\Http\Controllers\Api\V1\Comum\NotificacaoController;
use App\Http\Controllers\Api\V1\Comum\PesquisaController;
use Illuminate\Support\Facades\Route;

/*
| Ligações, pesquisa e notificações — comuns a todos os utilizadores autenticados.
*/

Route::middleware(['auth:sanctum', 'conta.activa'])->group(function () {
    $tipos = implode('|', array_map(fn (TipoLigacao $t) => $t->value, TipoLigacao::cases()));

    Route::prefix('ligacoes')->name('ligacoes.')->group(function () use ($tipos) {
        Route::get('/', [LigacaoController::class, 'index'])->name('index');
        Route::post('/', [LigacaoController::class, 'store'])->middleware('throttle:30,1')->name('store');
        Route::get('{tipo}/{id}', [LigacaoController::class, 'show'])
            ->where(['tipo' => $tipos, 'id' => '[0-9]+'])->name('show');
        Route::post('{tipo}/{id}/{accao}', [LigacaoController::class, 'accao'])
            ->where(['tipo' => $tipos, 'id' => '[0-9]+', 'accao' => implode('|', MudarEstadoLigacao::ACCOES)])
            ->name('accao');
    });

    Route::prefix('pesquisa')->name('pesquisa.')->middleware('throttle:60,1')->group(function () {
        Route::get('utilizadores', [PesquisaController::class, 'utilizadores'])->name('utilizadores');
        Route::get('escolas', [PesquisaController::class, 'escolas'])->name('escolas');
    });

    Route::prefix('notificacoes')->name('notificacoes.')->group(function () {
        Route::get('/', [NotificacaoController::class, 'index'])->name('index');
        Route::post('lidas', [NotificacaoController::class, 'marcarTodas'])->name('lidas');
        Route::post('{id}/lida', [NotificacaoController::class, 'marcarLida'])->name('lida');
    });
});
