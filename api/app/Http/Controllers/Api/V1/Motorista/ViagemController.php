<?php

namespace App\Http\Controllers\Api\V1\Motorista;

use App\Actions\Viagens\CicloDaViagem;
use App\Enums\TipoViagem;
use App\Http\Controllers\Controller;
use App\Http\Resources\AtribuicaoResource;
use App\Http\Resources\EstudanteEsperadoResource;
use App\Http\Resources\ViagemResource;
use App\Models\Viagem;
use App\Support\EstudantesEsperados;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/**
 * O dia do motorista: ver a atribuição, abrir a viagem, ver os estudantes esperados,
 * iniciar e terminar.
 *
 * @tags Motorista
 */
class ViagemController extends Controller
{
    private const RELACOES = ['escola', 'veiculo', 'rota', 'turno'];

    public function __construct(private CicloDaViagem $ciclo) {}

    /**
     * A minha atribuição
     *
     * Veículo, rota (com paragens) e turno em vigor; `data: null` se não tiver nenhuma.
     */
    public function atribuicao(Request $request): JsonResponse
    {
        $atribuicao = $request->user()->motorista->atribuicaoActiva;

        return response()->json(['data' => $atribuicao
            ? new AtribuicaoResource($atribuicao->load(['escola', 'veiculo.modelo.marca', 'rota.paragens', 'turno']))
            : null]);
    }

    /**
     * Viagem actual
     *
     * A viagem aberta (em preparação ou em curso), com a lista de estudantes esperados; `data: null` se não houver.
     */
    public function actual(Request $request): JsonResponse
    {
        $viagem = Viagem::activas()->where('motorista_id', $request->user()->motorista->id)->latest('id')->first();

        if (! $viagem) {
            return response()->json(['data' => null]);
        }

        return $this->comEsperados($viagem)->response();
    }

    /** Histórico das minhas viagens (paginado) */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['por_pagina' => ['nullable', 'integer', 'between:1,100']]);

        return ViagemResource::collection(
            Viagem::where('motorista_id', $request->user()->motorista->id)
                ->with(self::RELACOES)
                ->comTotais()
                ->orderByDesc('data')->orderByDesc('id')
                ->paginate($request->integer('por_pagina', 20))
        );
    }

    /**
     * Abrir viagem
     *
     * Abre a viagem de hoje (`tipo`: ida ou regresso) com a atribuição activa. 409 se não houver
     * atribuição, se já houver uma viagem aberta ou se essa viagem de hoje já tiver sido feita.
     */
    public function store(Request $request): JsonResponse
    {
        $dados = $request->validate(['tipo' => ['required', Rule::enum(TipoViagem::class)]]);
        $viagem = $this->ciclo->abrir($request->user()->motorista, TipoViagem::from($dados['tipo']));

        return $this->comEsperados($viagem)->response()->setStatusCode(201);
    }

    /** Ver viagem (com estudantes esperados) */
    public function show(Request $request, Viagem $viagem): ViagemResource
    {
        return $this->comEsperados($this->minha($request, $viagem));
    }

    /**
     * Iniciar viagem
     *
     * Não antes de 45 min (configurável) da hora do turno. Depois da hora é permitido e fica o atraso.
     */
    public function iniciar(Request $request, Viagem $viagem): ViagemResource
    {
        return $this->comEsperados($this->ciclo->iniciar($this->minha($request, $viagem)));
    }

    /** Terminar viagem (quem ainda estiver a bordo é dado como desembarcado) */
    public function terminar(Request $request, Viagem $viagem): ViagemResource
    {
        return $this->comEsperados($this->ciclo->terminar($this->minha($request, $viagem)));
    }

    /** Cancelar viagem (só antes de arrancar e sem ninguém a bordo) */
    public function cancelar(Request $request, Viagem $viagem): ViagemResource
    {
        return $this->comEsperados($this->ciclo->cancelar($this->minha($request, $viagem)));
    }

    private function minha(Request $request, Viagem $viagem): Viagem
    {
        abort_unless($viagem->motorista_id === $request->user()->motorista->id, 404, 'Recurso não encontrado.');

        return $viagem;
    }

    private function comEsperados(Viagem $viagem): ViagemResource
    {
        $viagem->load(self::RELACOES)->loadCount([
            'embarques as embarcados_count' => fn ($q) => $q->whereNotNull('embarcou_em'),
            'embarques as a_bordo_count' => fn ($q) => $q->whereNotNull('embarcou_em')->whereNull('desembarcou_em'),
            'embarques as ausentes_count' => fn ($q) => $q->where('ausente', true),
            'ocorrencias',
        ]);

        return (new ViagemResource($viagem))->additional([
            'esperados' => EstudanteEsperadoResource::collection(EstudantesEsperados::lista($viagem)),
        ]);
    }
}
