<?php

namespace App\Http\Controllers\Api\V1\Escola;

use App\Actions\Escola\CriarGestor;
use App\Http\Controllers\Controller;
use App\Http\Requests\Escola\NovoGestorRequest;
use App\Http\Resources\GestorResource;
use App\Models\Escola;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

/** @tags Escola · Gestores */
class GestorController extends Controller
{
    /** Listar gestores da escola */
    public function index(Escola $escola): AnonymousResourceCollection
    {
        return GestorResource::collection($escola->gestores()->orderBy('nome')->get());
    }

    /**
     * Acrescentar gestor
     *
     * Cria a conta de um novo gestor desta escola.
     */
    public function store(NovoGestorRequest $request, Escola $escola, CriarGestor $criar): JsonResponse
    {
        $gestor = $criar->executar($escola, $request->validated());

        return (new GestorResource($gestor->load('gestao')))->response()->setStatusCode(201);
    }

    /**
     * Remover gestor
     *
     * A conta do gestor é desactivada e apagada (soft delete). A escola tem de ficar com pelo menos um gestor.
     */
    public function destroy(Escola $escola, User $gestor): JsonResponse
    {
        abort_unless($gestor->geresEscola($escola->id), 404, 'Recurso não encontrado.');
        abort_if($escola->gestores()->count() <= 1, 422, 'A escola tem de ter pelo menos um gestor.');

        DB::transaction(function () use ($escola, $gestor) {
            $escola->gestores()->detach($gestor->id);
            $gestor->tokens()->delete();
            $gestor->update(['ativo' => false]);
            $gestor->delete();
        });

        return response()->json(null, 204);
    }
}
