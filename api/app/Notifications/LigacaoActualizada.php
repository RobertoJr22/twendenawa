<?php

namespace App\Notifications;

use App\Enums\EstadoLigacao;
use App\Enums\TipoLigacao;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** Aviso ao outro lado de uma ligação: novo pedido, aceite, recusado, cancelado ou terminado. */
class LigacaoActualizada extends Notification
{
    use Queueable;

    public function __construct(
        public TipoLigacao $tipo,
        public int $ligacaoId,
        public EstadoLigacao $estado,
        public string $quem,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    public function databaseType(object $notifiable): string
    {
        return 'ligacao';
    }

    public function broadcastType(): string
    {
        return 'ligacao';
    }

    public function toArray(object $notifiable): array
    {
        $verbo = match ($this->estado) {
            EstadoLigacao::Pendente => 'enviou um pedido de',
            EstadoLigacao::Aceite => 'aceitou o pedido de',
            EstadoLigacao::Recusado => 'recusou o pedido de',
            EstadoLigacao::Cancelado => 'cancelou o pedido de',
            EstadoLigacao::Terminado => 'terminou a',
        };

        return [
            'mensagem' => "{$this->quem} {$verbo} {$this->tipo->rotulo()}.",
            'ligacao' => ['tipo' => $this->tipo->value, 'id' => $this->ligacaoId],
            'estado' => $this->estado->value,
        ];
    }
}
