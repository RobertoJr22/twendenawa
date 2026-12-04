<?php

namespace App\Http\Controllers\Api\V1\Escola;

use App\Enums\EstadoViagem;
use App\Enums\TipoViagem;
use App\Http\Controllers\Controller;
use App\Http\Resources\EstudanteEsperadoResource;
use App\Http\Resources\ViagemResource;
use App\Models\Escola;
use App\Models\Viagem;
use App\Support\EstudantesEsperados;
use App\Support\Trajecto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/** @tags Escola · Viagens */
class ViagemController extends Controller
{
    private const RELACOES = ['motorista.user', 'veiculo', 'rota', 'turno'];

    /**
     * Listar viagens
     *
     * Por omissão as de hoje. Filtros: `dia` ou `de`/`ate`, `estado`, `tipo`, `rota_id`, `motorista_id`. Paginado.
     */
    public function index(Request $request, Escola $escola): AnonymousResourceCollection
    {
        $f = $request->validate([
            'dia' => ['nullable', 'date'],
            'de' => ['nullable', 'date'],
            'ate' => ['nullable', 'date', 'after_or_equal:de'],
            'estado' => ['nullable', Rule::enum(EstadoViagem::class)],
            'tipo' => ['nullable', Rule::enum(TipoViagem::class)],
            'rota_id' => ['nullable', 'integer'],
            'motorista_id' => ['nullable', 'integer'],
            'por_pagina' => ['nullable', 'integer', 'between:1,100'],
        ]);

        $porIntervalo = isset($f['de']) || isset($f['ate']);

        $viagens = $escola->viagens()
            ->with(self::RELACOES)
            ->comTotais()
            ->when(! $porIntervalo, fn ($q) => $q->whereDate('data', $f['dia'] ?? today()))
            ->when($f['de'] ?? null, fn ($q, $d) => $q->whereDate('data', '>=', $d))
            ->when($f['ate'] ?? null, fn ($q, $d) => $q->whereDate('data', '<=', $d))
            ->when($f['estado'] ?? null, fn ($q, $e) => $q->where('estado', $e))
            ->when($f['tipo'] ?? null, fn ($q, $t) => $q->where('tipo', $t))
            ->when($f['rota_id'] ?? null, fn ($q, $id) => $q->where('rota_id', $id))
            ->when($f['motorista_id'] ?? null, fn ($q, $id) => $q->where('motorista_id', $id))
            ->orderByDesc('data')
            ->orderByDesc('id')
            ->paginate($request->integer('por_pagina', 20));

        return ViagemResource::collection($viagens);
    }

    /**
     * Ver viagem
     *
     * Com embarques, ocorrências e, em `esperados`, a lista de estudantes da rota/turno e a situação de cada um.
     */
    public function show(Escola $escola, Viagem $viagem): ViagemResource
    {
        $viagem->load([...self::RELACOES, 'embarques.estudante.user', 'embarques.paragem', 'ocorrencias'])
            ->loadCount([
                'embarques as embarcados_count' => fn ($q) => $q->whereNotNull('embarcou_em'),
                'embarques as a_bordo_count' => fn ($q) => $q->whereNotNull('embarcou_em')->whereNull('desembarcou_em'),
                'embarques as ausentes_count' => fn ($q) => $q->where('ausente', true),
                'ocorrencias',
            ]);

        return (new ViagemResource($viagem))->additional([
            'esperados' => EstudanteEsperadoResource::collection(EstudantesEsperados::lista($viagem)),
        ]);
    }

    /**
     * Trajecto da viagem
     *
     * Todas as posições GPS por ordem, com a distância percorrida (em linha recta entre pontos).
     */
    public function trajecto(Escola $escola, Viagem $viagem): JsonResponse
    {
        return response()->json(['data' => Trajecto::daViagem($viagem)]);
    }
}
