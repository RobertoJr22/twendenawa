<?php

namespace App\Http\Controllers\Api\V1\Escola;

use App\Actions\Escola\CriarAtribuicao;
use App\Http\Controllers\Controller;
use App\Http\Requests\Escola\AtribuicaoRequest;
use App\Http\Resources\AtribuicaoResource;
use App\Models\Atribuicao;
use App\Models\Escola;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Quem conduz o quê, onde e quando: motorista + veículo + rota + turno.
 * Para mudar uma atribuição, termina-se a actual e cria-se outra (fica o histórico).
 *
 * @tags Escola · Atribuições
 */
class AtribuicaoController extends Controller
{
    private const RELACOES = ['motorista.user', 'veiculo.modelo.marca', 'rota', 'turno'];

    /**
     * Listar atribuições
     *
     * Por omissão só as activas; `todas=1` inclui o histórico. Filtro `motorista_id`.
     */
    public function index(Request $request, Escola $escola): AnonymousResourceCollection
    {
        $request->validate(['todas' => ['nullable', 'boolean'], 'motorista_id' => ['nullable', 'integer']]);

        $atribuicoes = $escola->atribuicoes()
            ->with(self::RELACOES)
            ->unless($request->boolean('todas'), fn ($q) => $q->activas())
            ->when($request->integer('motorista_id'), fn ($q, $id) => $q->where('motorista_id', $id))
            ->latest('inicio')
            ->latest('id')
            ->get();

        return AtribuicaoResource::collection($atribuicoes);
    }

    /**
     * Criar atribuição
     *
     * 422 se o motorista não estiver ligado à escola (ou tiver a carta expirada) ou se o veículo,
     * a rota ou o turno não forem da escola. 409 se o motorista já tiver uma atribuição activa
     * ou o veículo já estiver atribuído nesse turno.
     */
    public function store(AtribuicaoRequest $request, Escola $escola, CriarAtribuicao $criar): JsonResponse
    {
        $atribuicao = $criar->executar($escola, $request->validated());

        return (new AtribuicaoResource($atribuicao->load(self::RELACOES)))->response()->setStatusCode(201);
    }

    /** Ver atribuição */
    public function show(Escola $escola, Atribuicao $atribuicao): AtribuicaoResource
    {
        return new AtribuicaoResource($atribuicao->load(self::RELACOES));
    }

    /**
     * Terminar atribuição
     *
     * 409 se já estiver terminada ou se houver uma viagem aberta.
     */
    public function terminar(Escola $escola, Atribuicao $atribuicao): AtribuicaoResource
    {
        abort_if($atribuicao->fim !== null, 409, 'A atribuição já está terminada.');
        abort_if($atribuicao->viagens()->activas()->exists(), 409, 'Há uma viagem aberta com esta atribuição. Termine-a primeiro.');

        $atribuicao->update(['fim' => now()->toDateString()]);

        return new AtribuicaoResource($atribuicao->load(self::RELACOES));
    }
}
