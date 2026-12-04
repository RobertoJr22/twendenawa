<?php

namespace App\Http\Controllers\Api\V1\Escola;

use App\Actions\Escola\OrdenarParagens;
use App\Http\Controllers\Controller;
use App\Http\Requests\Escola\ParagemRequest;
use App\Http\Resources\ParagemResource;
use App\Models\Escola;
use App\Models\Matricula;
use App\Models\Paragem;
use App\Models\Rota;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** @tags Escola · Paragens */
class ParagemController extends Controller
{
    public function __construct(private OrdenarParagens $ordenar) {}

    /** Listar paragens da rota (pela ordem) */
    public function index(Escola $escola, Rota $rota): AnonymousResourceCollection
    {
        return ParagemResource::collection($rota->paragens);
    }

    /**
     * Acrescentar paragem
     *
     * Vai para o fim do percurso, ou para a posição `ordem` (as seguintes avançam uma posição).
     */
    public function store(ParagemRequest $request, Escola $escola, Rota $rota): JsonResponse
    {
        $dados = $request->validated();

        $paragem = DB::transaction(function () use ($rota, $dados) {
            $ids = $this->ordenar->idsActuais($rota);
            $paragem = $rota->paragens()->create([
                'ordem' => count($ids) + 1,
                'nome' => $dados['nome'],
                'latitude' => $dados['latitude'],
                'longitude' => $dados['longitude'],
            ]);

            if (isset($dados['ordem']) && $dados['ordem'] <= count($ids)) {
                array_splice($ids, $dados['ordem'] - 1, 0, [$paragem->id]);
                $this->ordenar->executar($rota, $ids);
            }

            return $paragem->refresh();
        });

        return (new ParagemResource($paragem))->response()->setStatusCode(201);
    }

    /** Actualizar paragem (nome e coordenadas) */
    public function update(ParagemRequest $request, Escola $escola, Rota $rota, Paragem $paragem): ParagemResource
    {
        $paragem->update($request->validated());

        return new ParagemResource($paragem);
    }

    /**
     * Apagar paragem
     *
     * Devolve 409 se houver matrículas abertas com esta paragem. As seguintes recuam uma posição.
     */
    public function destroy(Escola $escola, Rota $rota, Paragem $paragem): JsonResponse
    {
        abort_if(
            Matricula::where('paragem_id', $paragem->id)->abertas()->exists(),
            409,
            'Há estudantes matriculados com esta paragem. Mude-lhes a paragem primeiro.'
        );

        DB::transaction(function () use ($rota, $paragem) {
            $paragem->delete();
            $this->ordenar->executar($rota, $this->ordenar->idsActuais($rota));
        });

        return response()->json(null, 204);
    }

    /**
     * Reordenar paragens
     *
     * `ids`: todas as paragens da rota, pela nova ordem.
     */
    public function ordenar(Request $request, Escola $escola, Rota $rota): AnonymousResourceCollection
    {
        $dados = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer', 'distinct'],
        ]);

        $actuais = $this->ordenar->idsActuais($rota);
        $novos = array_map('intval', $dados['ids']);
        $a = $actuais;
        $b = $novos;
        sort($a);
        sort($b);
        if ($a !== $b) {
            throw ValidationException::withMessages([
                'ids' => 'A lista tem de conter exactamente todas as paragens desta rota.',
            ]);
        }

        $this->ordenar->executar($rota, $novos);

        return ParagemResource::collection($rota->paragens()->get());
    }
}
