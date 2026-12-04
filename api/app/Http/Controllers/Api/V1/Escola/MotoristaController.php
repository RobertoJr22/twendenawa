<?php

namespace App\Http\Controllers\Api\V1\Escola;

use App\Http\Controllers\Controller;
use App\Http\Resources\MotoristaDaEscolaResource;
use App\Models\Escola;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Motoristas ligados à escola. Os convites e pedidos gerem-se em /ligacoes.
 *
 * @tags Escola · Motoristas
 */
class MotoristaController extends Controller
{
    /** Listar motoristas ligados (com a atribuição em vigor, se houver) */
    public function index(Escola $escola): AnonymousResourceCollection
    {
        $ligacoes = $escola->ligacoesMotoristas()
            ->aceites()
            ->with(['motorista.user', 'motorista.atribuicaoActiva' => fn ($q) => $q->where('escola_id', $escola->id)])
            ->get()
            ->sortBy(fn ($l) => $l->motorista->user->nome)
            ->values();

        return MotoristaDaEscolaResource::collection($ligacoes);
    }
}
