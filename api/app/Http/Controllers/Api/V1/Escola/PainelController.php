<?php

namespace App\Http\Controllers\Api\V1\Escola;

use App\Enums\EstadoLigacao;
use App\Enums\EstadoViagem;
use App\Http\Controllers\Controller;
use App\Http\Resources\OcorrenciaResource;
use App\Models\Ausencia;
use App\Models\Embarque;
use App\Models\Escola;
use App\Models\Ocorrencia;
use Illuminate\Http\JsonResponse;

/** @tags Escola */
class PainelController extends Controller
{
    /**
     * Painel do dia
     *
     * Números de hoje (viagens por estado, estudantes transportados, ausências avisadas,
     * ocorrências) e pontos de atenção (matrículas sem rota/paragem/turno, cartas a expirar).
     */
    public function __invoke(Escola $escola): JsonResponse
    {
        $hoje = today();
        $viagensHoje = $escola->viagens()->whereDate('data', $hoje);

        $porEstado = (clone $viagensHoje)->selectRaw('estado, count(*) as total')->groupBy('estado')->pluck('total', 'estado');
        $idsHoje = (clone $viagensHoje)->select('id');

        $matriculas = $escola->matriculas()->where('estado', EstadoLigacao::Aceite);

        $ocorrencias = Ocorrencia::whereIn('viagem_id', $idsHoje)->latest()->limit(5)->get();

        return response()->json(['data' => [
            'data' => $hoje->toDateString(),
            'viagens' => collect(EstadoViagem::cases())
                ->mapWithKeys(fn (EstadoViagem $e) => [$e->value => (int) ($porEstado[$e->value] ?? 0)]),
            'estudantes_transportados' => Embarque::whereIn('viagem_id', $idsHoje)->whereNotNull('embarcou_em')
                ->distinct()->count('estudante_id'),
            'ausencias_avisadas' => Ausencia::whereDate('data', $hoje)
                ->whereIn('estudante_id', (clone $matriculas)->select('estudante_id'))->count(),
            'ocorrencias' => [
                'total' => Ocorrencia::whereIn('viagem_id', $idsHoje)->count(),
                'ultimas' => OcorrenciaResource::collection($ocorrencias),
            ],
            'frota' => [
                'motoristas_ligados' => $escola->ligacoesMotoristas()->aceites()->count(),
                'atribuicoes_activas' => $escola->atribuicoes()->activas()->count(),
                'veiculos_activos' => $escola->veiculos()->where('ativo', true)->count(),
            ],
            'atencao' => [
                'matriculas_sem_transporte' => (clone $matriculas)
                    ->where(fn ($q) => $q->whereNull('rota_id')->orWhereNull('paragem_id')->orWhereNull('turno_id'))
                    ->count(),
                'pedidos_pendentes' => $escola->ligacoesMotoristas()->pendentes()->count()
                    + $escola->matriculas()->pendentes()->count(),
                'cartas_a_expirar_30_dias' => $escola->motoristas()
                    ->whereDate('carta_validade', '<=', $hoje->copy()->addDays(30))->count(),
            ],
        ]]);
    }
}
