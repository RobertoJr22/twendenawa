<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\Papel;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/** @tags Admin · Utilizadores */
class UtilizadorController extends Controller
{
    /**
     * Listar utilizadores
     *
     * Filtros: `papel`, `ativo` (true/false), `pesquisa` (nome, username, email ou telefone). Paginado.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'papel' => ['nullable', Rule::enum(Papel::class)],
            'ativo' => ['nullable', 'boolean'],
            'pesquisa' => ['nullable', 'string', 'max:100'],
            'por_pagina' => ['nullable', 'integer', 'between:1,100'],
        ]);

        $utilizadores = User::query()
            ->when($request->filled('papel'), fn ($q) => $q->where('papel', $request->string('papel')))
            ->when($request->has('ativo'), fn ($q) => $q->where('ativo', $request->boolean('ativo')))
            ->when($request->filled('pesquisa'), function ($q) use ($request) {
                $termo = '%'.$request->string('pesquisa').'%';
                $q->where(fn ($q) => $q->where('nome', 'like', $termo)
                    ->orWhere('username', 'like', $termo)
                    ->orWhere('email', 'like', $termo)
                    ->orWhere('telefone', 'like', $termo));
            })
            ->orderBy('nome')
            ->paginate($request->integer('por_pagina', 20));

        return UserResource::collection($utilizadores);
    }

    /** Ver utilizador (com o perfil do papel) */
    public function show(User $utilizador): UserResource
    {
        if ($relacao = $utilizador->relacaoDoPerfil()) {
            $utilizador->load($relacao);
        }

        return new UserResource($utilizador);
    }

    /**
     * Activar / desactivar conta
     *
     * Uma conta desactivada perde todas as sessões abertas. O admin não pode desactivar a própria conta.
     */
    public function alterarEstado(Request $request, User $utilizador): UserResource
    {
        $dados = $request->validate(['ativo' => ['required', 'boolean']]);

        abort_if(
            $utilizador->is($request->user()) && ! $dados['ativo'],
            422,
            'Não pode desactivar a sua própria conta.'
        );

        $utilizador->update(['ativo' => $dados['ativo']]);
        if (! $dados['ativo']) {
            $utilizador->tokens()->delete();
        }

        return new UserResource($utilizador);
    }
}
