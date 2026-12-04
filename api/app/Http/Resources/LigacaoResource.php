<?php

namespace App\Http\Resources;

use App\Enums\EstadoLigacao;
use App\Enums\ParteLigacao;
use App\Enums\TipoLigacao;
use App\Models\Matricula;
use App\Models\User;
use App\Support\PartesDaLigacao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Uma ligação de qualquer tipo, vista por quem pede: inclui que lado(s) representa
 * e que acções pode fazer agora (`pode`).
 */
class LigacaoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $tipo = TipoLigacao::doModelo($this->resource);
        $minhas = $request->user() ? PartesDaLigacao::doUtilizador($request->user(), $this->resource) : [];

        $dados = [
            'id' => $this->id,
            'tipo' => $tipo->value,
            'tipo_rotulo' => $tipo->rotulo(),
            'estado' => $this->estado->value,
            'solicitado_por' => $this->solicitado_por->value,
            'minhas_partes' => array_map(fn (ParteLigacao $p) => $p->value, $minhas),
            'pode' => static::accoes($this->resource, $minhas),
        ];

        foreach ($tipo->partes() as $parte) {
            $dados[$parte->value] = $this->parte($parte);
        }

        if ($this->resource instanceof Matricula) {
            $dados['transporte'] = [
                'rota' => $this->rota ? ['id' => $this->rota->id, 'nome' => $this->rota->nome] : null,
                'paragem' => $this->paragem ? ['id' => $this->paragem->id, 'nome' => $this->paragem->nome, 'ordem' => $this->paragem->ordem] : null,
                'turno' => $this->turno ? new TurnoResource($this->turno) : null,
            ];
        }

        if (array_key_exists('parentesco', $this->resource->getAttributes())) {
            $dados['parentesco'] = $this->parentesco;
        }

        return $dados + [
            'pedido_em' => $this->created_at?->toIso8601String(),
            'respondido_em' => $this->respondido_em?->toIso8601String(),
            'terminado_em' => $this->terminado_em?->toIso8601String(),
        ];
    }

    private function parte(ParteLigacao $parte): mixed
    {
        return match ($parte) {
            ParteLigacao::Escola => new EscolaResumoResource($this->escola),
            ParteLigacao::Motorista => new UtilizadorPublicoResource($this->motorista->user),
            ParteLigacao::Estudante => new UtilizadorPublicoResource($this->estudante->user),
            ParteLigacao::Encarregado => new UtilizadorPublicoResource($this->encarregado->user),
        };
    }

    /** O que este utilizador pode fazer agora com a ligação. */
    public static function accoesPara(User $user, Model $ligacao): array
    {
        return static::accoes($ligacao, PartesDaLigacao::doUtilizador($user, $ligacao));
    }

    /** @param  list<ParteLigacao>  $minhas */
    private static function accoes(Model $ligacao, array $minhas): array
    {
        [$a, $b] = TipoLigacao::doModelo($ligacao)->partes();
        $outro = $ligacao->solicitado_por === $a ? $b : $a;
        $pendente = $ligacao->estado === EstadoLigacao::Pendente;

        return [
            'aceitar' => $pendente && in_array($outro, $minhas, true),
            'recusar' => $pendente && in_array($outro, $minhas, true),
            'cancelar' => $pendente && in_array($ligacao->solicitado_por, $minhas, true),
            'terminar' => $ligacao->estado === EstadoLigacao::Aceite && $minhas !== [],
        ];
    }
}
