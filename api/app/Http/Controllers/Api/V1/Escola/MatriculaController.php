<?php

namespace App\Http\Controllers\Api\V1\Escola;

use App\Enums\EstadoLigacao;
use App\Enums\TipoLigacao;
use App\Http\Controllers\Controller;
use App\Http\Resources\LigacaoResource;
use App\Models\Escola;
use App\Models\Matricula;
use App\Support\DadosDeTransporte;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/**
 * Estudantes matriculados no transporte da escola. Pedir/aceitar/terminar faz-se em /ligacoes;
 * aqui lista-se e define-se a rota, paragem e turno de cada estudante.
 *
 * @tags Escola · Matrículas
 */
class MatriculaController extends Controller
{
    /**
     * Listar matrículas
     *
     * Por omissão só as aceites. Filtros: `estado`, `rota_id`, `turno_id`, `pesquisa` (nome ou username)
     * e `sem_transporte=1` (falta a rota, a paragem ou o turno).
     */
    public function index(Request $request, Escola $escola): AnonymousResourceCollection
    {
        $filtros = $request->validate([
            'estado' => ['nullable', Rule::enum(EstadoLigacao::class)],
            'rota_id' => ['nullable', 'integer'],
            'turno_id' => ['nullable', 'integer'],
            'pesquisa' => ['nullable', 'string', 'max:100'],
            'sem_transporte' => ['nullable', 'boolean'],
            'por_pagina' => ['nullable', 'integer', 'between:1,100'],
        ]);

        $matriculas = $escola->matriculas()
            ->with(TipoLigacao::Matricula->relacoes())
            ->where('estado', $filtros['estado'] ?? EstadoLigacao::Aceite->value)
            ->when($filtros['rota_id'] ?? null, fn ($q, $id) => $q->where('rota_id', $id))
            ->when($filtros['turno_id'] ?? null, fn ($q, $id) => $q->where('turno_id', $id))
            ->when($request->boolean('sem_transporte'), fn ($q) => $q
                ->where(fn ($q) => $q->whereNull('rota_id')->orWhereNull('paragem_id')->orWhereNull('turno_id')))
            ->when($filtros['pesquisa'] ?? null, fn ($q, $termo) => $q->whereHas('estudante.user', fn ($q) => $q
                ->where(fn ($q) => $q->where('nome', 'like', "%{$termo}%")->orWhere('username', 'like', "%{$termo}%"))))
            ->latest('updated_at')
            ->paginate($request->integer('por_pagina', 20));

        return LigacaoResource::collection($matriculas);
    }

    /**
     * Definir o transporte do estudante
     *
     * Rota, paragem (da rota) e turno. Mudar de rota sem indicar paragem limpa a paragem.
     */
    public function update(Request $request, Escola $escola, Matricula $matricula): LigacaoResource
    {
        abort_unless($matricula->estado->estaAberta(), 409, 'A matrícula já não está activa.');

        $dados = $request->validate(DadosDeTransporte::regras());
        $matricula->update(DadosDeTransporte::validar($escola, $dados, $matricula->only(DadosDeTransporte::CAMPOS)));

        return new LigacaoResource($matricula->refresh()->load(TipoLigacao::Matricula->relacoes()));
    }
}
