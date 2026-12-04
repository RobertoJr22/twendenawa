<?php

namespace App\Http\Controllers\Api\V1\Escola;

use App\Http\Controllers\Controller;
use App\Http\Requests\Escola\TurnoRequest;
use App\Http\Resources\TurnoResource;
use App\Models\Escola;
use App\Models\Matricula;
use App\Models\Turno;
use App\Support\EmUso;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** @tags Escola · Turnos */
class TurnoController extends Controller
{
    /** Listar turnos */
    public function index(Escola $escola): AnonymousResourceCollection
    {
        return TurnoResource::collection($escola->turnos()->orderBy('hora_ida')->get());
    }

    /** Criar turno */
    public function store(TurnoRequest $request, Escola $escola): JsonResponse
    {
        $turno = $escola->turnos()->create($request->validated());

        return (new TurnoResource($turno))->response()->setStatusCode(201);
    }

    /** Ver turno */
    public function show(Escola $escola, Turno $turno): TurnoResource
    {
        return new TurnoResource($turno);
    }

    /** Actualizar turno */
    public function update(TurnoRequest $request, Escola $escola, Turno $turno): TurnoResource
    {
        $turno->update($request->validated());

        return new TurnoResource($turno);
    }

    /**
     * Apagar turno
     *
     * Devolve 409 se o turno tiver matrículas abertas ou já tiver sido usado em atribuições.
     * Nesses casos, desactive-o (`ativo: false`).
     */
    public function destroy(Escola $escola, Turno $turno): JsonResponse
    {
        abort_if(
            Matricula::where('turno_id', $turno->id)->abertas()->exists(),
            409,
            'O turno tem matrículas abertas. Desactive-o em vez de o apagar.'
        );

        EmUso::apagar($turno, 'O turno já foi usado em atribuições. Desactive-o em vez de o apagar.');

        return response()->json(null, 204);
    }
}
