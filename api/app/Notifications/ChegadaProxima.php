<?php

namespace App\Notifications;

use App\Enums\TipoViagem;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** "A carrinha está a chegar": na ida, para ir para a paragem; no regresso, para ir buscar. */
class ChegadaProxima extends Notification
{
    use Queueable;

    public function __construct(
        public int $viagemId,
        public TipoViagem $tipo,
        public int $estudanteId,
        public string $estudante,
        public string $paragem,
        public int $metros,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    public function databaseType(object $notifiable): string
    {
        return 'chegada_proxima';
    }

    public function broadcastType(): string
    {
        return 'chegada_proxima';
    }

    public function toArray(object $notifiable): array
    {
        $mensagem = $this->tipo === TipoViagem::Ida
            ? "O transporte de {$this->estudante} está a cerca de {$this->metros} m da paragem {$this->paragem}."
            : "{$this->estudante} está a chegar à paragem {$this->paragem} (cerca de {$this->metros} m).";

        return [
            'mensagem' => $mensagem,
            'viagem_id' => $this->viagemId,
            'estudante_id' => $this->estudanteId,
            'metros' => $this->metros,
        ];
    }
}
