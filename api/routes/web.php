<?php

use Illuminate\Support\Facades\Route;

// A v2 é só API. A raiz indica onde estão a API e a documentação.
Route::get('/', fn () => response()->json([
    'app' => config('app.name'),
    'api' => url('/api/v1'),
    'documentacao' => url('/docs/api'),
]));
