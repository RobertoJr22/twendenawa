<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Admin\AlterarEstadoEscola;
use App\Actions\Admin\CriarEscola;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CriarEscolaRequest;
use App\Http\Resources\EscolaResource;
use App\Models\Escola;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Para ver e editar uma escola usa-se GET/PATCH /escolas/{escola} (comum ao admin e ao gestor).
 *
 * @tags Admin · Escolas
 */
class EscolaController extends Controller
{
    /**
     * Listar escolas
     *
     * Filtros: `pesquisa` (nome, email ou bairro), `ativo` (true/false). Paginado.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'pesquisa' => ['nullable', 'string', 'max:100'],
            'ativo' => ['nullable', 'boolean'],
            'por_pagina' => ['nullable', 'integer', 'between:1,100'],
        ]);

        $escolas = Escola::query()
            ->with('bairro.distrito.municipio')
            ->withCount(['rotas', 'veiculos', 'turnos'])
            ->when($request->filled('pesquisa'), function ($q) use ($request) {
                $termo = '%'.$request->string('pesquisa').'%';
                $q->where(fn ($q) => $q->where('nome', 'like', $termo)
                    ->orWhere('email', 'like', $termo)
                    ->orWhereRelation('bairro', 'nome', 'like', $termo));
            })
            ->when($request->has('ativo'), fn ($q) => $q->where('ativo', $request->boolean('ativo')))
            ->orderBy('nome')
            ->paginate($request->integer('por_pagina', 20));

        return EscolaResource::collection($escolas);
    }

    /**
     * Criar escola
     *
     * Cria a escola e a conta do primeiro gestor (`gestor.*`). O gestor pode depois
     * acrescentar outros gestores.
     */
    public function store(CriarEscolaRequest $request, CriarEscola $criar): JsonResponse
    {
        $escola = $criar->executar($request->validated());

        return (new EscolaResource($escola->load(['bairro.distrito.municipio', 'gestores'])))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Desactivar escola
     *
     * A escola e os seus gestores ficam inactivos (os gestores perdem o acesso).
     * Os dados não são apagados; pode ser reactivada.
     */
    public function desactivar(Escola $escola, AlterarEstadoEscola $alterar): EscolaResource
    {
        return new EscolaResource($alterar->executar($escola, false));
    }

    /** Reactivar escola */
    public function activar(Escola $escola, AlterarEstadoEscola $alterar): EscolaResource
    {
        return new EscolaResource($alterar->executar($escola, true));
    }
}
