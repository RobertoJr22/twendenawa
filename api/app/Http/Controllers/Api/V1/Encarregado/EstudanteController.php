<?php

namespace App\Http\Controllers\Api\V1\Encarregado;

use App\Actions\Encarregado\CriarEstudanteACargo;
use App\Http\Controllers\Controller;
use App\Http\Requests\Encarregado\CriarEstudanteRequest;
use App\Http\Resources\EstudanteACargoResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** @tags Encarregado · Estudantes */
class EstudanteController extends Controller
{
    /** Listar estudantes a meu cargo (ligação aceite), com a matrícula activa */
    public function index(Request $request): AnonymousResourceCollection
    {
        $ligacoes = $request->user()->encarregado->ligacoes()
            ->aceites()
            ->with(['estudante.user', 'estudante.matriculaActiva.escola', 'estudante.matriculaActiva.rota',
                'estudante.matriculaActiva.paragem', 'estudante.matriculaActiva.turno'])
            ->get();

        return EstudanteACargoResource::collection($ligacoes);
    }

    /**
     * Registar estudante a meu cargo
     *
     * Para crianças sem conta: cria o estudante sem email/senha (não inicia sessão) e a ligação
     * fica logo aceite. O username gerado serve para o matricular numa escola.
     */
    public function store(CriarEstudanteRequest $request, CriarEstudanteACargo $criar): JsonResponse
    {
        $ligacao = $criar->executar($request->user(), $request->validated());

        return (new EstudanteACargoResource($ligacao->load('estudante.user')))->response()->setStatusCode(201);
    }
}
