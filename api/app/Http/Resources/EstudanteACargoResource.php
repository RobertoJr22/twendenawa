<?php

namespace App\Http\Resources;

use App\Models\EncarregadoEstudante;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Um estudante visto pelo seu encarregado. @mixin EncarregadoEstudante */
class EstudanteACargoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $estudante = $this->estudante;
        $matricula = $estudante->relationLoaded('matriculaActiva') ? $estudante->matriculaActiva : null;

        return [
            'ligacao_id' => $this->id,
            'parentesco' => $this->parentesco,
            'utilizador' => new UtilizadorPublicoResource($estudante->user),
            'tem_login' => $estudante->user->podeIniciarSessao(),
            'perfil' => new EstudanteResource($estudante),
            'matricula' => $matricula ? [
                'id' => $matricula->id,
                'escola' => new EscolaResumoResource($matricula->escola),
                'rota' => $matricula->rota ? ['id' => $matricula->rota->id, 'nome' => $matricula->rota->nome] : null,
                'paragem' => $matricula->paragem ? ['id' => $matricula->paragem->id, 'nome' => $matricula->paragem->nome] : null,
                'turno' => $matricula->turno ? new TurnoResource($matricula->turno) : null,
            ] : null,
        ];
    }
}
