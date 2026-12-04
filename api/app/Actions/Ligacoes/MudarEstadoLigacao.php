<?php

namespace App\Actions\Ligacoes;

use App\Enums\EstadoLigacao;
use App\Enums\ParteLigacao;
use App\Enums\TipoLigacao;
use App\Models\Atribuicao;
use App\Models\EscolaMotorista;
use App\Models\Matricula;
use App\Models\User;
use App\Models\Viagem;
use App\Support\DadosDeTransporte;
use App\Support\PartesDaLigacao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * As respostas a um pedido de ligação:
 * - aceitar / recusar: só o lado que NÃO pediu, enquanto pendente;
 * - cancelar: só quem pediu, enquanto pendente;
 * - terminar: qualquer dos lados, depois de aceite.
 */
class MudarEstadoLigacao
{
    public const ACCOES = ['aceitar', 'recusar', 'cancelar', 'terminar'];

    public function __construct(private AvisarOutroLado $avisar) {}

    public function executar(User $user, Model $ligacao, string $accao, array $dados = []): Model
    {
        $partes = PartesDaLigacao::doUtilizador($user, $ligacao);
        abort_if($partes === [], 404, 'Recurso não encontrado.');

        $parte = match ($accao) {
            'aceitar', 'recusar' => $this->outroLado($ligacao, $partes),
            'cancelar' => $this->quemPediu($ligacao, $partes),
            'terminar' => $partes[0],
        };

        DB::transaction(function () use ($ligacao, $accao, $dados) {
            $ligacao->refresh();

            if ($accao === 'terminar') {
                abort_unless($ligacao->estaAceite(), 409, 'Só se pode terminar uma ligação aceite.');
            } else {
                abort_unless($ligacao->estaPendente(), 409, 'Este pedido já não está pendente.');
            }

            match ($accao) {
                'aceitar' => $this->aceitar($ligacao, $dados),
                'recusar' => $ligacao->update(['estado' => EstadoLigacao::Recusado, 'respondido_em' => now()]),
                'cancelar' => $ligacao->update(['estado' => EstadoLigacao::Cancelado, 'respondido_em' => now()]),
                'terminar' => $this->terminar($ligacao),
            };
        });

        $this->avisar->executar($ligacao, $user, $parte);

        return $ligacao;
    }

    private function aceitar(Model $ligacao, array $dados): void
    {
        $extra = [];

        if ($ligacao instanceof EscolaMotorista) {
            abort_if(
                EscolaMotorista::where('motorista_id', $ligacao->motorista_id)->aceites()->exists(),
                409,
                'O motorista já está ligado a outra escola.'
            );
        }

        if ($ligacao instanceof Matricula) {
            abort_if(
                Matricula::where('estudante_id', $ligacao->estudante_id)->aceites()->exists(),
                409,
                'O estudante já está matriculado noutra escola.'
            );
            // A escola pode definir o transporte ao aceitar.
            if ($ligacao->solicitado_por !== ParteLigacao::Escola) {
                $extra = DadosDeTransporte::validar($ligacao->escola, $dados, $ligacao->only(DadosDeTransporte::CAMPOS));
            }
        }

        $ligacao->update(['estado' => EstadoLigacao::Aceite, 'respondido_em' => now()] + $extra);
    }

    private function terminar(Model $ligacao): void
    {
        if ($ligacao instanceof EscolaMotorista) {
            $atribuicoes = Atribuicao::where('escola_id', $ligacao->escola_id)
                ->where('motorista_id', $ligacao->motorista_id)
                ->activas();

            abort_if(
                Viagem::whereIn('atribuicao_id', (clone $atribuicoes)->select('id'))->activas()->exists(),
                409,
                'O motorista tem uma viagem em curso. Termine-a primeiro.'
            );

            // Sem escola, o motorista deixa de ter veículo/rota atribuídos.
            $atribuicoes->update(['fim' => now()->toDateString()]);
        }

        $ligacao->update(['estado' => EstadoLigacao::Terminado, 'terminado_em' => now()]);
    }

    /** @param  list<ParteLigacao>  $partes */
    private function outroLado(Model $ligacao, array $partes): ParteLigacao
    {
        [$a, $b] = TipoLigacao::doModelo($ligacao)->partes();
        $outro = $ligacao->solicitado_por === $a ? $b : $a;

        abort_unless(in_array($outro, $partes, true), 403, 'Só o outro lado pode responder a este pedido.');

        return $outro;
    }

    /** @param  list<ParteLigacao>  $partes */
    private function quemPediu(Model $ligacao, array $partes): ParteLigacao
    {
        abort_unless(in_array($ligacao->solicitado_por, $partes, true), 403, 'Só quem fez o pedido o pode cancelar.');

        return $ligacao->solicitado_por;
    }
}
