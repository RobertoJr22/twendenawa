<?php

namespace App\Events;

use App\Models\Posicao;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Nova posição do veículo: para o mapa da viagem e o painel da escola. */
class PosicaoRegistada implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Posicao $posicao, public int $escolaId) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("viagem.{$this->posicao->viagem_id}"),
            new PrivateChannel("escola.{$this->escolaId}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'posicao';
    }

    public function broadcastWith(): array
    {
        return [
            'viagem_id' => $this->posicao->viagem_id,
            'latitude' => $this->posicao->latitude,
            'longitude' => $this->posicao->longitude,
            'velocidade' => $this->posicao->velocidade,
            'registada_em' => $this->posicao->registada_em->toIso8601String(),
        ];
    }
}
