<?php

namespace App\Http\Middleware;

use App\Enums\Papel;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Só deixa passar utilizadores com um dos papéis indicados.
 * Uso nas rotas: ->middleware('papel:admin') ou 'papel:gestor_escola,admin'
 */
class GarantirPapel
{
    public function handle(Request $request, Closure $next, string ...$papeis): Response
    {
        $user = $request->user();
        $permitidos = array_map(fn (string $p) => Papel::from($p), $papeis);

        abort_unless($user && $user->temPapel(...$permitidos), 403, __('auth.sem_permissao'));

        return $next($request);
    }
}
