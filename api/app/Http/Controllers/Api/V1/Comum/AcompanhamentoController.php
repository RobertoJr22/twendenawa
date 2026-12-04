<?php

namespace App\Http\Controllers\Api\V1\Comum;

use App\Enums\EstadoLigacao;
use App\Enums\TipoAusencia;
use App\Http\Controllers\Controller;
use App\Http\Resources\AusenciaResource;
use App\Http\Resources\EmbarqueResource;
use App\Http\Resources\ViagemResource;
use App\Models\Ausencia;
use App\Models\Embarque;
use App\Models\Estudante;
use App\Models\Matricula;
use App\Models\Viagem;
use App\Support\PartesDaLigacao;
use App\Support\Trajecto;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/**
 * Acompanhar um estudante: viagem actual, histórico e avisos de ausência.
 * Serve o próprio estudante (/estudante/...) e os encarregados (/encarregado/estudantes/{estudante}/...).
 *
 * @tags Acompanhamento
 */
class AcompanhamentoController extends Controller
{
    /**
     * Viagem actual do estudante
     *
     * A viagem aberta hoje na rota/turno da matrícula, com a situação do estudante (`minha_situacao`),
     * as paragens da rota (`paragens`, `minha_paragem_id`) e a última posição conhecida. `data: null` se não houver.
     */
    public function viagemActual(Request $request, ?Estudante $estudante = null): JsonResponse
    {
        $estudante = $this->estudante($request, $estudante);
        $matricula = $this->matricula($estudante);

        $viagem = $matricula ? Viagem::activas()
            ->where('escola_id', $matricula->escola_id)
            ->where('rota_id', $matricula->rota_id)
            ->where('turno_id', $matricula->turno_id)
            ->whereDate('data', today())
            ->with(['escola', 'motorista.user', 'veiculo', 'rota', 'turno', 'ultimaPosicao'])
            ->latest('id')
            ->first() : null;

        if (! $viagem) {
            return response()->json(['data' => null]);
        }

        $embarque = $viagem->embarques()->where('estudante_id', $estudante->id)->first();
        $posicao = $viagem->ultimaPosicao;

        return (new ViagemResource($viagem))->additional([
            'minha_situacao' => $embarque ? (new EmbarqueResource($embarque))->toArray($request)['situacao'] : 'por_embarcar',
            // Para desenhar a rota no mapa e realçar a paragem do estudante.
            'minha_paragem_id' => $matricula->paragem_id,
            'paragens' => $viagem->rota->paragens()->orderBy('ordem')->get(['id', 'ordem', 'nome', 'latitude', 'longitude'])
                ->map(fn ($p) => [
                    'id' => $p->id,
                    'ordem' => $p->ordem,
                    'nome' => $p->nome,
                    'latitude' => $p->latitude === null ? null : (float) $p->latitude,
                    'longitude' => $p->longitude === null ? null : (float) $p->longitude,
                ]),
            'ultima_posicao' => $posicao ? [
                'latitude' => $posicao->latitude,
                'longitude' => $posicao->longitude,
                'registada_em' => $posicao->registada_em->toIso8601String(),
            ] : null,
            // Com ?trajecto=1: o percurso feito até agora (últimos 500 pontos), para desenhar o mapa ao abrir.
            'trajecto' => $request->boolean('trajecto') ? Trajecto::daViagem($viagem, 500) : null,
            // Depois, as novas posições chegam em tempo real neste canal privado.
            'canal' => "private-viagem.{$viagem->id}",
        ])->response();
    }

    /** Histórico de viagens do estudante (embarques, faltas), mais recentes primeiro */
    public function historico(Request $request, ?Estudante $estudante = null): AnonymousResourceCollection
    {
        $estudante = $this->estudante($request, $estudante);
        $request->validate(['por_pagina' => ['nullable', 'integer', 'between:1,100']]);

        $embarques = Embarque::where('estudante_id', $estudante->id)
            ->with(['paragem', 'viagem.motorista.user', 'viagem.veiculo', 'viagem.rota', 'viagem.turno', 'viagem.escola'])
            ->latest('id')
            ->paginate($request->integer('por_pagina', 20));

        return EmbarqueResource::collection($embarques);
    }

    /** Avisos de ausência (de hoje em diante) */
    public function ausencias(Request $request, ?Estudante $estudante = null): AnonymousResourceCollection
    {
        $estudante = $this->estudante($request, $estudante);

        return AusenciaResource::collection(
            $estudante->ausencias()->whereDate('data', '>=', today())->orderBy('data')->get()
        );
    }

    /**
     * Avisar ausência
     *
     * "Hoje/amanhã não vai": `dia` (hoje ou depois), `tipo` (ida, regresso ou dia_todo) e `motivo` opcional.
     * O motorista vê o aviso na lista de estudantes esperados.
     */
    public function avisarAusencia(Request $request, ?Estudante $estudante = null): JsonResponse
    {
        $estudante = $this->estudante($request, $estudante);
        $dados = $request->validate([
            'dia' => ['required', 'date', 'after_or_equal:today', 'before:+90 days'],
            'tipo' => ['required', Rule::enum(TipoAusencia::class)],
            'motivo' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $ausencia = $estudante->ausencias()->create([
                'data' => $dados['dia'],
                'tipo' => $dados['tipo'],
                'motivo' => $dados['motivo'] ?? null,
                'criado_por_id' => $request->user()->id,
            ]);
        } catch (UniqueConstraintViolationException) {
            abort(409, 'Já existe este aviso de ausência.');
        }

        return (new AusenciaResource($ausencia))->response()->setStatusCode(201);
    }

    /** Retirar aviso de ausência (só de hoje em diante) */
    public function retirarAusencia(Request $request, Ausencia $ausencia): JsonResponse
    {
        $this->estudante($request, $ausencia->estudante);
        abort_if($ausencia->data->lt(today()), 409, 'Não se pode retirar um aviso de um dia que já passou.');
        $ausencia->delete();

        return response()->json(null, 204);
    }

    private function estudante(Request $request, ?Estudante $estudante): Estudante
    {
        $estudante ??= $request->user()->estudante;
        abort_unless(
            $estudante && PartesDaLigacao::falaPeloEstudante($request->user(), $estudante->id),
            404,
            'Recurso não encontrado.'
        );

        return $estudante;
    }

    private function matricula(Estudante $estudante): ?Matricula
    {
        return $estudante->matriculas()->where('estado', EstadoLigacao::Aceite)->latest('id')->first();
    }
}
