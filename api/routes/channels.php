<?php

use App\Broadcasting\ViagemChannel;
use App\Models\Escola;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

/*
| Canais privados (Reverb). Autorização em POST /api/broadcasting/auth com o token Sanctum.
*/

// Notificações do próprio utilizador, em tempo real
Broadcast::channel('App.Models.User.{id}', fn (User $user, $id) => (string) $user->id === (string) $id);

// Posição e estado de uma viagem
Broadcast::channel('viagem.{viagem}', ViagemChannel::class);

// Tudo o que acontece nas viagens de uma escola (painel da escola)
Broadcast::channel('escola.{escola}', fn (User $user, Escola $escola) => $user->can('gerir', $escola));
