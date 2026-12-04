<?php

namespace App\Http\Controllers\Api\V1\Estudante;

use App\Enums\EstadoLigacao;
use App\Enums\TipoLigacao;
use App\Http\Controllers\Controller;
use App\Http\Resources\AusenciaResource;
use App\Http\Resources\LigacaoResource;
use App\Http\Resources\UtilizadorPublicoResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** @tags Estudante */
class PainelController extends Controller
{
    /**
     * Painel do estudante
     *
     * Matrícula (escola, rota, paragem, turno), encarregados, próximos avisos de ausência e
     * notificações por ler. A viagem actual está em /estudante/viagem-actual.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        $estudante = $user->estudante;

        $matricula = $estudante->matriculas()
            ->where('estado', EstadoLigacao::Aceite)
            ->with(TipoLigacao::Matricula->relacoes())
            ->latest('id')
            ->first();

        $encarregados = $estudante->ligacoesEncarregados()
            ->where('estado', EstadoLigacao::Aceite)
            ->with('encarregado.user')
            ->get();

        return response()->json(['data' => [
            'matricula' => $matricula ? new LigacaoResource($matricula) : null,
            'encarregados' => $encarregados->map(fn ($l) => [
                'parentesco' => $l->parentesco,
                'utilizador' => new UtilizadorPublicoResource($l->encarregado->user),
            ]),
            'proximas_ausencias' => AusenciaResource::collection(
                $estudante->ausencias()->whereDate('data', '>=', today())->orderBy('data')->limit(5)->get()
            ),
            'notificacoes_nao_lidas' => $user->unreadNotifications()->count(),
        ]]);
    }
}
