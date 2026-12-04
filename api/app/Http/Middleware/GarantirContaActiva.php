<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bloqueia pedidos de contas desactivadas, mesmo que ainda tenham um token válido.
 * O token usado é revogado, para a sessão não continuar viva no dispositivo.
 */
class GarantirContaActiva
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->ativo) {
            $user->currentAccessToken()?->delete();
            abort(403, __('auth.inactiva'));
        }

        return $next($request);
    }
}
