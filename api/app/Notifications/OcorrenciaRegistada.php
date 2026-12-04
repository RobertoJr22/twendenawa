<?php

namespace App\Notifications;

use App\Models\Ocorrencia;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** Avisa os gestores da escola de uma ocorrência registada pelo motorista. */
class OcorrenciaRegistada extends Notification
{
    use Queueable;

    public function __construct(public Ocorrencia $ocorrencia) {}

    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    public function databaseType(object $notifiable): string
    {
        return 'ocorrencia';
    }

    public function broadcastType(): string
    {
        return 'ocorrencia';
    }

    public function toArray(object $notifiable): array
    {
        $motorista = $this->ocorrencia->motorista->user->nome;
        $categoria = $this->ocorrencia->categoria->value;

        return [
            'mensagem' => "{$motorista} registou uma ocorrência ({$categoria}): {$this->ocorrencia->descricao}",
            'ocorrencia_id' => $this->ocorrencia->id,
            'viagem_id' => $this->ocorrencia->viagem_id,
            'categoria' => $this->ocorrencia->categoria->value,
        ];
    }
}
