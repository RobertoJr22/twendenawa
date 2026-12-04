<?php

namespace App\Http\Controllers\Api\V1\Motorista;

use App\Actions\Viagens\RegistarPosicoes;
use App\Enums\EstadoViagem;
use App\Http\Controllers\Controller;
use App\Models\Viagem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** @tags Motorista */
class PosicaoController extends Controller
{
    /**
     * Enviar posição GPS
     *
     * Só com a viagem em curso. `posicoes`: uma ou várias (até 50, ex. guardadas sem rede), cada uma
     * com `latitude`, `longitude` e opcionalmente `velocidade` (km/h), `precisao` (m) e `registada_em`.
     * A mais recente é transmitida em tempo real no canal `viagem.{id}`; se o veículo estiver perto da
     * paragem de um estudante, a família é avisada.
     */
    public function store(Request $request, Viagem $viagem, RegistarPosicoes $registar): JsonResponse
    {
        abort_unless($viagem->motorista_id === $request->user()->motorista->id, 404, 'Recurso não encontrado.');
        abort_unless($viagem->estado === EstadoViagem::EmCurso, 409, 'A viagem não está em curso.');

        $dados = $request->validate([
            'posicoes' => ['required', 'array', 'min:1', 'max:'.config('twendenawa.viagem.max_posicoes_por_envio')],
            'posicoes.*.latitude' => ['required', 'numeric', 'between:-90,90'],
            'posicoes.*.longitude' => ['required', 'numeric', 'between:-180,180'],
            'posicoes.*.velocidade' => ['nullable', 'numeric', 'between:0,250'],
            'posicoes.*.precisao' => ['nullable', 'numeric', 'between:0,10000'],
            'posicoes.*.registada_em' => ['nullable', 'date', 'before_or_equal:+1 minute', 'after_or_equal:'.$viagem->iniciada_em?->copy()->subMinute()],
        ]);

        $ultima = $registar->executar($viagem, $dados['posicoes']);

        return response()->json(['data' => [
            'guardadas' => count($dados['posicoes']),
            'ultima' => [
                'latitude' => $ultima->latitude,
                'longitude' => $ultima->longitude,
                'registada_em' => $ultima->registada_em->toIso8601String(),
            ],
        ]], 201);
    }
}
