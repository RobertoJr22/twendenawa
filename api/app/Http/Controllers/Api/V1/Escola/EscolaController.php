<?php

namespace App\Http\Controllers\Api\V1\Escola;

use App\Http\Controllers\Controller;
use App\Http\Requests\Escola\DadosEscolaRequest;
use App\Http\Resources\EscolaResource;
use App\Models\Escola;

/**
 * Dados da escola. Acessível ao admin e aos gestores da própria escola.
 *
 * @tags Escola
 */
class EscolaController extends Controller
{
    /** Ver escola */
    public function show(Escola $escola): EscolaResource
    {
        return new EscolaResource(
            $escola->load(['bairro.distrito.municipio', 'gestores'])->loadCount(['rotas', 'veiculos', 'turnos'])
        );
    }

    /** Actualizar dados da escola */
    public function update(DadosEscolaRequest $request, Escola $escola): EscolaResource
    {
        $escola->update($request->validated());

        return $this->show($escola);
    }
}
