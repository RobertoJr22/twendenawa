<?php

namespace App\Events;

use App\Models\Embarque;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Movimento de um estudante, só para o painel da escola. As famílias recebem
 * os movimentos dos seus pelas notificações (canal do próprio utilizador).
 */
class EmbarqueRegistado implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Embarque $embarque, public string $evento, public int $escolaId) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel("escola.{$this->escolaId}")];
    }

    public function broadcastAs(): string
    {
        return 'embarque';
    }

    public function broadcastWith(): array
    {
        return [
            'viagem_id' => $this->embarque->viagem_id,
            'estudante_id' => $this->embarque->estudante_id,
            'evento' => $this->evento,
            'embarcou_em' => $this->embarque->embarcou_em?->toIso8601String(),
            'desembarcou_em' => $this->embarque->desembarcou_em?->toIso8601String(),
        ];
    }
}
