<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Actions\Auth\RegistarUtilizador;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegistoRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags Autenticação
 */
class RegistoController extends Controller
{
    /**
     * Registar conta
     *
     * Registo público de motorista, estudante ou encarregado. Devolve o utilizador
     * criado e um token de acesso (Bearer). Contas de admin e de gestor de escola
     * não se criam aqui.
     *
     * @unauthenticated
     */
    public function __invoke(RegistoRequest $request, RegistarUtilizador $registar): JsonResponse
    {
        $user = $registar->executar($request->validated());
        $token = $user->createToken($request->input('dispositivo', 'registo'))->plainTextToken;

        $user->load($user->relacaoDoPerfil());

        return response()->json([
            'data' => [
                'token' => $token,
                'tipo_token' => 'Bearer',
                'utilizador' => new UserResource($user),
            ],
        ], 201);
    }
}
