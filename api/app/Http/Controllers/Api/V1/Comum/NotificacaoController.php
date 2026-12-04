<?php

namespace App\Http\Controllers\Api\V1\Comum;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificacaoResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** @tags Notificações */
class NotificacaoController extends Controller
{
    /**
     * Listar notificações
     *
     * Mais recentes primeiro. `nao_lidas=1` mostra só as não lidas. `meta.nao_lidas` traz o total por ler.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'nao_lidas' => ['nullable', 'boolean'],
            'por_pagina' => ['nullable', 'integer', 'between:1,100'],
        ]);
        $user = $request->user();

        $notificacoes = ($request->boolean('nao_lidas') ? $user->unreadNotifications() : $user->notifications())
            ->paginate($request->integer('por_pagina', 20));

        return NotificacaoResource::collection($notificacoes)
            ->additional(['meta' => ['nao_lidas' => $user->unreadNotifications()->count()]]);
    }

    /** Marcar uma notificação como lida */
    public function marcarLida(Request $request, string $id): NotificacaoResource
    {
        $notificacao = $request->user()->notifications()->findOrFail($id);
        $notificacao->markAsRead();

        return new NotificacaoResource($notificacao);
    }

    /** Marcar todas como lidas */
    public function marcarTodas(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return response()->json(null, 204);
    }
}
