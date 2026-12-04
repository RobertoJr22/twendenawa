<?php

namespace App\Http\Controllers\Api\V1\Comum;

use App\Actions\Ligacoes\MudarEstadoLigacao;
use App\Actions\Ligacoes\PedirLigacao;
use App\Enums\EstadoLigacao;
use App\Enums\TipoLigacao;
use App\Http\Controllers\Controller;
use App\Http\Requests\Ligacoes\PedirLigacaoRequest;
use App\Http\Resources\LigacaoResource;
use App\Support\DadosDeTransporte;
use App\Support\LigacoesVisiveis;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/**
 * Ligações escola↔motorista, matrículas escola↔estudante e encarregado↔estudante.
 * Funcionam como pedidos de amizade: pedir → aceitar | recusar | cancelar; aceite → terminar.
 *
 * @tags Ligações
 */
class LigacaoController extends Controller
{
    /**
     * Listar as minhas ligações
     *
     * Filtros: `tipo`, `estado`, `direcao` (`recebidos`: pedidos pendentes a que posso responder;
     * `enviados`: pedidos pendentes que fiz). Ordenadas da mais recente para a mais antiga.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $filtros = $request->validate([
            'tipo' => ['nullable', Rule::enum(TipoLigacao::class)],
            'estado' => ['nullable', Rule::enum(EstadoLigacao::class)],
            'direcao' => ['nullable', Rule::in(['recebidos', 'enviados'])],
        ]);

        $tipos = isset($filtros['tipo']) ? [TipoLigacao::from($filtros['tipo'])] : TipoLigacao::cases();
        $user = $request->user();

        $ligacoes = collect($tipos)
            ->flatMap(function (TipoLigacao $tipo) use ($user, $filtros) {
                $q = LigacoesVisiveis::query($user, $tipo);
                if (! $q) {
                    return [];
                }

                return $q->with($tipo->relacoes())
                    ->when($filtros['estado'] ?? null, fn ($q, $e) => $q->where('estado', $e))
                    ->when(isset($filtros['direcao']), fn ($q) => $q->pendentes())
                    ->latest('updated_at')
                    ->limit(200)
                    ->get();
            })
            ->when(isset($filtros['direcao']), function ($ligacoes) use ($user, $filtros) {
                $accao = $filtros['direcao'] === 'recebidos' ? 'aceitar' : 'cancelar';

                return $ligacoes->filter(fn ($l) => LigacaoResource::accoesPara($user, $l)[$accao]);
            })
            ->sortByDesc('updated_at')
            ->values();

        return LigacaoResource::collection($ligacoes);
    }

    /**
     * Fazer um pedido de ligação
     *
     * - `escola_motorista`: o gestor indica `username` do motorista; o motorista indica `escola_id`.
     * - `matricula`: o gestor indica `username` do estudante (e opcionalmente `rota_id`, `paragem_id`, `turno_id`);
     *   o estudante indica `escola_id`; o encarregado indica `escola_id` e `username` do estudante a seu cargo.
     * - `encarregado_estudante`: cada lado indica o `username` do outro (e opcionalmente `parentesco`).
     *
     * O outro lado recebe uma notificação. 409 se já houver um pedido pendente ou ligação activa
     * entre os dois, ou se o motorista/estudante já estiver ligado a uma escola.
     */
    public function store(PedirLigacaoRequest $request, PedirLigacao $pedir): JsonResponse
    {
        $tipo = $request->tipo();
        $ligacao = $pedir->executar($request->user(), $tipo, $request->validated());

        return (new LigacaoResource($ligacao->load($tipo->relacoes())))->response()->setStatusCode(201);
    }

    /** Ver uma ligação */
    public function show(Request $request, string $tipo, int $id): LigacaoResource
    {
        return new LigacaoResource($this->encontrar($request, $tipo, $id));
    }

    /**
     * Responder a uma ligação
     *
     * `accao`: `aceitar` ou `recusar` (o outro lado, enquanto pendente), `cancelar` (quem pediu,
     * enquanto pendente) ou `terminar` (qualquer lado, depois de aceite). Ao aceitar uma matrícula
     * pedida pelo estudante, a escola pode indicar `rota_id`, `paragem_id` e `turno_id`.
     * Terminar a ligação de um motorista termina também as suas atribuições nessa escola.
     */
    public function accao(Request $request, string $tipo, int $id, string $accao, MudarEstadoLigacao $mudar): LigacaoResource
    {
        $dados = $request->validate(DadosDeTransporte::regras());
        $ligacao = $this->encontrar($request, $tipo, $id);

        $mudar->executar($request->user(), $ligacao, $accao, $dados);

        return new LigacaoResource($ligacao->refresh()->load(TipoLigacao::from($tipo)->relacoes()));
    }

    private function encontrar(Request $request, string $tipo, int $id)
    {
        $tipoLigacao = TipoLigacao::tryFrom($tipo);
        abort_unless($tipoLigacao, 404, 'Recurso não encontrado.');

        $q = LigacoesVisiveis::query($request->user(), $tipoLigacao);
        abort_unless($q, 404, 'Recurso não encontrado.');

        return $q->with($tipoLigacao->relacoes())->findOrFail($id);
    }
}
