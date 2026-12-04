<?php

namespace App\Http\Controllers\Api\V1\Motorista;

use App\Actions\Viagens\MovimentarEstudante;
use App\Enums\CategoriaOcorrencia;
use App\Enums\Papel;
use App\Http\Controllers\Controller;
use App\Http\Resources\EmbarqueResource;
use App\Http\Resources\OcorrenciaResource;
use App\Models\Viagem;
use App\Notifications\OcorrenciaRegistada;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;

/** @tags Motorista */
class EmbarqueController extends Controller
{
    /**
     * Registar movimento de um estudante
     *
     * `accao`: `embarcar` (em preparação ou em curso), `desembarcar` (em curso) ou `ausente`
     * (não apareceu). O estudante tem de estar matriculado na rota e turno da viagem.
     * O estudante e os encarregados são avisados.
     */
    public function store(Request $request, Viagem $viagem, MovimentarEstudante $movimentar): JsonResponse
    {
        $this->minha($request, $viagem);
        $dados = $request->validate([
            'estudante_id' => ['required', 'integer'],
            'accao' => ['required', Rule::in(['embarcar', 'desembarcar', 'ausente'])],
        ]);

        $embarque = match ($dados['accao']) {
            'embarcar' => $movimentar->embarcar($viagem, $dados['estudante_id']),
            'desembarcar' => $movimentar->desembarcar($viagem, $dados['estudante_id']),
            'ausente' => $movimentar->marcarAusente($viagem, $dados['estudante_id']),
        };

        // Sempre 200: é o registo de um movimento, mesmo quando cria a linha do embarque.
        return (new EmbarqueResource($embarque->load(['estudante.user', 'paragem'])))->response()->setStatusCode(200);
    }

    /**
     * Registar ocorrência
     *
     * Categoria (atraso, avaria, incidente, comportamento, outro) e descrição. Os gestores da escola são avisados.
     */
    public function ocorrencia(Request $request, Viagem $viagem): JsonResponse
    {
        $this->minha($request, $viagem);
        abort_unless($viagem->data->isToday(), 409, 'Só se registam ocorrências em viagens de hoje.');

        $dados = $request->validate([
            'categoria' => ['required', Rule::enum(CategoriaOcorrencia::class)],
            'descricao' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $ocorrencia = $viagem->ocorrencias()->create($dados + ['motorista_id' => $viagem->motorista_id]);

        $gestores = $viagem->escola->gestores()->where('ativo', true)->where('papel', Papel::GestorEscola)->get();
        Notification::send($gestores, new OcorrenciaRegistada($ocorrencia->load('motorista.user')));

        return (new OcorrenciaResource($ocorrencia))->response()->setStatusCode(201);
    }

    private function minha(Request $request, Viagem $viagem): void
    {
        abort_unless($viagem->motorista_id === $request->user()->motorista->id, 404, 'Recurso não encontrado.');
    }
}
