<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Notifications\DatabaseNotification;

/** @mixin DatabaseNotification */
class NotificacaoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tipo' => $this->type,
            'mensagem' => $this->data['mensagem'] ?? null,
            'dados' => $this->data,
            'lida' => $this->read_at !== null,
            'lida_em' => $this->read_at?->toIso8601String(),
            'criada_em' => $this->created_at?->toIso8601String(),
        ];
    }
}
