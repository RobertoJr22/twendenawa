<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\CatalogoResource;
use App\Models\Bairro;
use App\Models\Distrito;
use App\Models\Marca;
use App\Models\Modelo;
use App\Models\Municipio;
use App\Support\EmUso;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Gestão dos catálogos (localização e marcas/modelos de viaturas).
 * `{tipo}`: municipios, distritos, bairros, marcas ou modelos.
 * Para listar usa-se os catálogos públicos (/catalogo/...).
 *
 * @tags Admin · Catálogos
 */
class CatalogoController extends Controller
{
    /** tipo => [modelo, coluna do pai, tabela do pai] */
    private const TIPOS = [
        'municipios' => [Municipio::class, null, null],
        'distritos' => [Distrito::class, 'municipio_id', 'municipios'],
        'bairros' => [Bairro::class, 'distrito_id', 'distritos'],
        'marcas' => [Marca::class, null, null],
        'modelos' => [Modelo::class, 'marca_id', 'marcas'],
    ];

    /** Criar item de catálogo */
    public function store(Request $request, string $tipo): JsonResponse
    {
        [$classe, $pai, $tabelaPai] = $this->tipo($tipo);

        $dados = $request->validate($this->regras($request, $classe, $pai, $tabelaPai));
        $item = $classe::create($dados);

        return (new CatalogoResource($item))->response()->setStatusCode(201);
    }

    /** Renomear item de catálogo */
    public function update(Request $request, string $tipo, int $id): CatalogoResource
    {
        [$classe, $pai, $tabelaPai] = $this->tipo($tipo);
        $item = $classe::findOrFail($id);

        $dados = $request->validate($this->regras($request, $classe, $pai, $tabelaPai, $item));
        $item->update($dados);

        return new CatalogoResource($item);
    }

    /**
     * Apagar item de catálogo
     *
     * Devolve 409 se o item estiver a ser usado (ex.: bairro de uma escola, modelo de um veículo).
     */
    public function destroy(string $tipo, int $id): JsonResponse
    {
        [$classe] = $this->tipo($tipo);
        $item = $classe::findOrFail($id);

        EmUso::apagar($item, 'Este item está a ser usado e não pode ser apagado.');

        return response()->json(null, 204);
    }

    /** @return array{0: class-string<Model>, 1: ?string, 2: ?string} */
    private function tipo(string $tipo): array
    {
        abort_unless(isset(self::TIPOS[$tipo]), 404, 'Catálogo desconhecido.');

        return self::TIPOS[$tipo];
    }

    private function regras(Request $request, string $classe, ?string $pai, ?string $tabelaPai, ?Model $item = null): array
    {
        $tabela = (new $classe)->getTable();
        $paiId = $request->input($pai ?? '_', $item?->{$pai ?? '_'});

        $unico = Rule::unique($tabela, 'nome')->ignore($item?->id);
        if ($pai) {
            $unico->where($pai, $paiId);
        }

        $regras = ['nome' => [$item ? 'sometimes' : 'required', 'string', 'min:2', 'max:100', $unico]];
        if ($pai) {
            $regras[$pai] = [$item ? 'sometimes' : 'required', 'integer', Rule::exists($tabelaPai, 'id')];
        }

        return $regras;
    }
}
