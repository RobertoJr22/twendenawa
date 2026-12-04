<?php

namespace App\Http\Controllers\Api\V1\Escola;

use App\Actions\Escola\CriarRota;
use App\Http\Controllers\Controller;
use App\Http\Requests\Escola\RotaRequest;
use App\Http\Resources\RotaResource;
use App\Models\Escola;
use App\Models\Rota;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** @tags Escola · Rotas */
class RotaController extends Controller
{
    /**
     * Listar rotas
     *
     * Filtros: `ativo` (true/false), `pesquisa` (nome).
     */
    public function index(Request $request, Escola $escola): AnonymousResourceCollection
    {
        $request->validate([
            'ativo' => ['nullable', 'boolean'],
            'pesquisa' => ['nullable', 'string', 'max:100'],
        ]);

        $rotas = $escola->rotas()
            ->withCount('paragens')
            ->when($request->has('ativo'), fn ($q) => $q->where('ativo', $request->boolean('ativo')))
            ->when($request->filled('pesquisa'), fn ($q) => $q->where('nome', 'like', '%'.$request->string('pesquisa').'%'))
            ->orderBy('nome')
            ->get();

        return RotaResource::collection($rotas);
    }

    /**
     * Criar rota
     *
     * Pode incluir logo as paragens (`paragens[]`), pela ordem do percurso.
     */
    public function store(RotaRequest $request, Escola $escola, CriarRota $criar): JsonResponse
    {
        $rota = $criar->executar($escola, $request->validated());

        return (new RotaResource($rota->load('paragens')))->response()->setStatusCode(201);
    }

    /** Ver rota (com paragens) */
    public function show(Escola $escola, Rota $rota): RotaResource
    {
        return new RotaResource($rota->load('paragens'));
    }

    /** Actualizar rota */
    public function update(RotaRequest $request, Escola $escola, Rota $rota): RotaResource
    {
        $rota->update($request->validated());

        return new RotaResource($rota->load('paragens'));
    }

    /**
     * Apagar rota
     *
     * Devolve 409 se a rota estiver numa atribuição activa ou tiver matrículas abertas.
     */
    public function destroy(Escola $escola, Rota $rota): JsonResponse
    {
        abort_if(
            $rota->atribuicoes()->activas()->exists() || $rota->matriculas()->abertas()->exists(),
            409,
            'A rota está a ser usada (atribuição activa ou matrículas abertas). Desactive-a em vez de a apagar.'
        );

        $rota->delete();

        return response()->json(null, 204);
    }
}
