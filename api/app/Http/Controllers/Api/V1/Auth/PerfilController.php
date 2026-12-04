<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ActualizarPerfilRequest;
use App\Http\Requests\Auth\AlterarSenhaRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * @tags Autenticação
 */
class PerfilController extends Controller
{
    /**
     * Os meus dados
     *
     * Utilizador autenticado, com o perfil do seu papel (e a escola, se for gestor).
     */
    public function show(Request $request): UserResource
    {
        return new UserResource($this->comPerfil($request->user()));
    }

    /**
     * Actualizar os meus dados
     *
     * Só os campos enviados são alterados. Papel, email e senha não se mudam aqui.
     */
    public function update(ActualizarPerfilRequest $request): UserResource
    {
        $user = $request->user();
        $dados = $request->validated();

        DB::transaction(function () use ($user, $dados) {
            $user->update(Arr::only($dados, ['nome', 'username', 'telefone']));

            $relacao = $user->relacaoDoPerfil();
            $camposPerfil = Arr::except($dados, ['nome', 'username', 'telefone']);
            if ($camposPerfil && in_array($relacao, ['motorista', 'estudante', 'encarregado'], true)) {
                $user->{$relacao}->update($camposPerfil);
            }
        });

        return new UserResource($this->comPerfil($user->fresh()));
    }

    /**
     * Alterar a senha
     *
     * Exige a senha actual. As sessões noutros dispositivos são terminadas.
     */
    public function alterarSenha(AlterarSenhaRequest $request): Response
    {
        $user = $request->user();
        $user->update(['password' => $request->validated('password')]);

        // Termina as outras sessões, mantém a actual
        $user->tokens()->whereKeyNot($user->currentAccessToken()->id)->delete();

        return response()->noContent();
    }

    private function comPerfil(User $user): User
    {
        if ($relacao = $user->relacaoDoPerfil()) {
            $user->loadMissing($relacao);
        }

        return $user;
    }
}
