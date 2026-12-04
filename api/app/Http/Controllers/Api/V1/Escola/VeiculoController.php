<?php

namespace App\Http\Controllers\Api\V1\Escola;

use App\Http\Controllers\Controller;
use App\Http\Requests\Escola\VeiculoRequest;
use App\Http\Resources\VeiculoResource;
use App\Models\Escola;
use App\Models\Veiculo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** @tags Escola · Veículos */
class VeiculoController extends Controller
{
    /**
     * Listar veículos
     *
     * Filtros: `ativo` (true/false), `pesquisa` (matrícula). `em_servico` diz se tem atribuição activa.
     */
    public function index(Request $request, Escola $escola): AnonymousResourceCollection
    {
        $request->validate([
            'ativo' => ['nullable', 'boolean'],
            'pesquisa' => ['nullable', 'string', 'max:30'],
        ]);

        $veiculos = $escola->veiculos()
            ->with('modelo.marca')
            ->withCount(['atribuicoes as atribuicoes_activas_count' => fn ($q) => $q->activas()])
            ->when($request->has('ativo'), fn ($q) => $q->where('ativo', $request->boolean('ativo')))
            ->when($request->filled('pesquisa'), fn ($q) => $q->where('matricula', 'like', '%'.$request->string('pesquisa').'%'))
            ->orderBy('matricula')
            ->get();

        return VeiculoResource::collection($veiculos);
    }

    /** Registar veículo */
    public function store(VeiculoRequest $request, Escola $escola): JsonResponse
    {
        $veiculo = $escola->veiculos()->create($request->validated());

        return (new VeiculoResource($veiculo->load('modelo.marca')))->response()->setStatusCode(201);
    }

    /** Ver veículo */
    public function show(Escola $escola, Veiculo $veiculo): VeiculoResource
    {
        return new VeiculoResource($this->carregar($veiculo));
    }

    /** Actualizar veículo */
    public function update(VeiculoRequest $request, Escola $escola, Veiculo $veiculo): VeiculoResource
    {
        $veiculo->update($request->validated());

        return new VeiculoResource($this->carregar($veiculo));
    }

    /**
     * Apagar veículo
     *
     * Devolve 409 se o veículo tiver uma atribuição activa (termine-a primeiro).
     */
    public function destroy(Escola $escola, Veiculo $veiculo): JsonResponse
    {
        abort_if(
            $veiculo->atribuicoes()->activas()->exists(),
            409,
            'O veículo está atribuído a um motorista. Termine a atribuição primeiro.'
        );

        $veiculo->delete();

        return response()->json(null, 204);
    }

    private function carregar(Veiculo $veiculo): Veiculo
    {
        return $veiculo->load('modelo.marca')
            ->loadCount(['atribuicoes as atribuicoes_activas_count' => fn ($q) => $q->activas()]);
    }
}
