<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * @tags Autenticação
 */
class SessaoController extends Controller
{
    /**
     * Iniciar sessão
     *
     * Aceita email ou nome de utilizador em `login`. Devolve um token Bearer para
     * usar no cabeçalho `Authorization`. Após 5 tentativas falhadas num minuto,
     * o login fica bloqueado temporariamente (429).
     *
     * @unauthenticated
     */
    public function store(LoginRequest $request): JsonResponse
    {
        $user = $request->autenticar();

        abort_unless($user->ativo, 403, __('auth.inactiva'));

        $token = $user->createToken($request->input('dispositivo') ?: 'sessao')->plainTextToken;

        if ($relacao = $user->relacaoDoPerfil()) {
            $user->load($relacao);
        }

        return response()->json([
            'data' => [
                'token' => $token,
                'tipo_token' => 'Bearer',
                'utilizador' => new UserResource($user),
            ],
        ]);
    }

    /**
     * Terminar sessão
     *
     * Revoga o token usado neste pedido (os outros dispositivos continuam com sessão).
     */
    public function destroy(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }
}
