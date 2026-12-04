<?php

use App\Http\Middleware\GarantirContaActiva;
use App\Http\Middleware\GarantirPapel;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    // Canais privados autenticados com o token Sanctum: POST /api/broadcasting/auth
    ->withBroadcasting(
        __DIR__.'/../routes/channels.php',
        ['prefix' => 'api', 'middleware' => ['api', 'auth:sanctum', 'conta.activa']],
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'papel' => GarantirPapel::class,
            'conta.activa' => GarantirContaActiva::class,
        ]);

        // A API não tem página de login: um pedido sem token recebe 401 em JSON
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('api/*') ? null : '/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $naApi = fn (Request $request) => $request->is('api/*') || $request->expectsJson();

        // Na API, os erros são sempre devolvidos em JSON (nunca páginas HTML)
        $exceptions->shouldRenderJsonWhen($naApi);

        // Mensagens em português para os erros mais comuns
        $exceptions->render(function (AuthenticationException $e, Request $request) use ($naApi) {
            if ($naApi($request)) {
                return response()->json(['message' => __('auth.nao_autenticado')], 401);
            }
        });

        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) use ($naApi) {
            if ($naApi($request)) {
                $mensagem = $e->getMessage();
                if ($mensagem === '' || $mensagem === 'This action is unauthorized.') {
                    $mensagem = __('auth.sem_permissao');
                }

                return response()->json(['message' => $mensagem], 403);
            }
        });

        $exceptions->render(function (NotFoundHttpException $e, Request $request) use ($naApi) {
            if ($naApi($request)) {
                return response()->json(['message' => 'Recurso não encontrado.'], 404);
            }
        });
    })->create();
