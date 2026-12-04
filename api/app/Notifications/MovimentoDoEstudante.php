<?php

namespace App\Notifications;

use App\Models\Embarque;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** Avisa o estudante (se tiver login) e os encarregados: embarcou, desembarcou ou faltou à viagem. */
class MovimentoDoEstudante extends Notification
{
    use Queueable;

    public function __construct(public Embarque $embarque, public string $evento) {}

    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    public function databaseType(object $notifiable): string
    {
        return 'embarque';
    }

    public function broadcastType(): string
    {
        return 'embarque';
    }

    public function toArray(object $notifiable): array
    {
        $nome = $this->embarque->estudante->user->nome;
        $viagem = $this->embarque->viagem;
        $sentido = $viagem->tipo->value === 'ida' ? 'na ida para a escola' : 'no regresso a casa';
        $hora = now()->format('H:i');
        $paragem = $this->embarque->paragem?->nome;

        $mensagem = match ($this->evento) {
            'embarcou' => "{$nome} embarcou às {$hora} {$sentido}".($paragem ? " (paragem {$paragem})." : '.'),
            'desembarcou' => $viagem->tipo->value === 'ida'
                ? "{$nome} chegou à escola às {$hora}."
                : "{$nome} desembarcou às {$hora}".($paragem ? " na paragem {$paragem}." : '.'),
            'ausente' => "{$nome} não apareceu para a viagem {$sentido}.",
        };

        return [
            'mensagem' => $mensagem,
            'evento' => $this->evento,
            'viagem_id' => $viagem->id,
            'estudante_id' => $this->embarque->estudante_id,
        ];
    }
}
