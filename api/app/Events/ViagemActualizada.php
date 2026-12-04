<?php

namespace App\Events;

use App\Models\Viagem;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** A viagem mudou de estado (aberta, em curso, concluída, cancelada). */
class ViagemActualizada implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Viagem $viagem) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("viagem.{$this->viagem->id}"),
            new PrivateChannel("escola.{$this->viagem->escola_id}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'viagem.estado';
    }

    public function broadcastWith(): array
    {
        return [
            'viagem_id' => $this->viagem->id,
            'tipo' => $this->viagem->tipo->value,
            'estado' => $this->viagem->estado->value,
            'iniciada_em' => $this->viagem->iniciada_em?->toIso8601String(),
            'terminada_em' => $this->viagem->terminada_em?->toIso8601String(),
        ];
    }
}
