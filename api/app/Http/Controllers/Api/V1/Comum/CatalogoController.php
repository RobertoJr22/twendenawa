<?php

namespace App\Http\Controllers\Api\V1\Comum;

use App\Http\Controllers\Controller;
use App\Http\Resources\CatalogoResource;
use App\Models\Distrito;
use App\Models\Marca;
use App\Models\Municipio;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Catálogos de leitura pública, para preencher formulários (moradas e viaturas).
 *
 * @tags Catálogos
 */
class CatalogoController extends Controller
{
    /**
     * Municípios
     *
     * @unauthenticated
     */
    public function municipios(): AnonymousResourceCollection
    {
        return CatalogoResource::collection(Municipio::orderBy('nome')->get());
    }

    /**
     * Distritos de um município
     *
     * @unauthenticated
     */
    public function distritos(Municipio $municipio): AnonymousResourceCollection
    {
        return CatalogoResource::collection($municipio->distritos()->orderBy('nome')->get());
    }

    /**
     * Bairros de um distrito
     *
     * @unauthenticated
     */
    public function bairros(Distrito $distrito): AnonymousResourceCollection
    {
        return CatalogoResource::collection($distrito->bairros()->orderBy('nome')->get());
    }

    /**
     * Marcas de viaturas
     *
     * @unauthenticated
     */
    public function marcas(): AnonymousResourceCollection
    {
        return CatalogoResource::collection(Marca::orderBy('nome')->get());
    }

    /**
     * Modelos de uma marca
     *
     * @unauthenticated
     */
    public function modelos(Marca $marca): AnonymousResourceCollection
    {
        return CatalogoResource::collection($marca->modelos()->orderBy('nome')->get());
    }
}
