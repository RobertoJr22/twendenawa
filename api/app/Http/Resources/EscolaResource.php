<?php

namespace App\Http\Resources;

use App\Models\Escola;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Escola */
class EscolaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $bairro = $this->whenLoaded('bairro');

        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'nif' => $this->nif,
            'email' => $this->email,
            'telefone' => $this->telefone,
            'morada' => $this->morada,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'foto' => $this->foto,
            'ativo' => $this->ativo,
            'localizacao' => $this->when($this->relationLoaded('bairro'), fn () => [
                'bairro' => ['id' => $bairro->id, 'nome' => $bairro->nome],
                'distrito' => ['id' => $bairro->distrito->id, 'nome' => $bairro->distrito->nome],
                'municipio' => ['id' => $bairro->distrito->municipio->id, 'nome' => $bairro->distrito->municipio->nome],
            ]),
            'gestores' => GestorResource::collection($this->whenLoaded('gestores')),
            'totais' => $this->when(isset($this->rotas_count), fn () => [
                'rotas' => $this->rotas_count,
                'veiculos' => $this->veiculos_count,
                'turnos' => $this->turnos_count,
            ]),
            'criado_em' => $this->created_at?->toIso8601String(),
        ];
    }
}
