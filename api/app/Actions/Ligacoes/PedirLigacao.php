<?php

namespace App\Actions\Ligacoes;

use App\Enums\EstadoLigacao;
use App\Enums\Papel;
use App\Enums\ParteLigacao;
use App\Enums\TipoLigacao;
use App\Models\Escola;
use App\Models\EscolaMotorista;
use App\Models\Matricula;
use App\Models\User;
use App\Support\DadosDeTransporte;
use App\Support\PartesDaLigacao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cria um pedido de ligação (estado pendente). Qualquer lado pode pedir:
 *
 * | tipo                  | quem pede   | indica                                  |
 * |-----------------------|-------------|-----------------------------------------|
 * | escola_motorista      | gestor      | username do motorista                   |
 * |                       | motorista   | escola_id                               |
 * | matricula             | gestor      | username do estudante (+ rota/paragem/turno) |
 * |                       | estudante   | escola_id                               |
 * |                       | encarregado | escola_id + username do estudante a cargo |
 * | encarregado_estudante | encarregado | username do estudante (+ parentesco)    |
 * |                       | estudante   | username do encarregado (+ parentesco)  |
 */
class PedirLigacao
{
    public function __construct(private AvisarOutroLado $avisar) {}

    public function executar(User $user, TipoLigacao $tipo, array $dados): Model
    {
        [$atributos, $parte] = match ($tipo) {
            TipoLigacao::EscolaMotorista => $this->escolaMotorista($user, $dados),
            TipoLigacao::Matricula => $this->matricula($user, $dados),
            TipoLigacao::EncarregadoEstudante => $this->encarregadoEstudante($user, $dados),
        };

        $ligacao = DB::transaction(function () use ($tipo, $atributos, $parte, $user) {
            $classe = $tipo->modelo();
            $par = array_intersect_key($atributos, array_flip(['escola_id', 'motorista_id', 'estudante_id', 'encarregado_id']));

            abort_if(
                $classe::where($par)->abertas()->lockForUpdate()->exists(),
                409,
                'Já existe um pedido pendente ou uma ligação activa entre estes dois.'
            );

            return $classe::create($atributos + [
                'estado' => EstadoLigacao::Pendente,
                'solicitado_por' => $parte,
                'solicitado_por_user_id' => $user->id,
            ]);
        });

        $this->avisar->executar($ligacao, $user, $parte);

        return $ligacao;
    }

    /** @return array{0: array, 1: ParteLigacao} */
    private function escolaMotorista(User $user, array $dados): array
    {
        if ($user->temPapel(Papel::GestorEscola)) {
            $escola = $this->escolaGerida($user);
            $motorista = $this->utilizador($dados, Papel::Motorista)->motorista;
            $parte = ParteLigacao::Escola;
        } elseif ($user->temPapel(Papel::Motorista)) {
            $escola = $this->escola($dados);
            $motorista = $user->motorista;
            $parte = ParteLigacao::Motorista;
        } else {
            $this->naoPode();
        }

        abort_if(
            EscolaMotorista::where('motorista_id', $motorista->id)->aceites()->exists(),
            409,
            'O motorista já está ligado a uma escola. A ligação actual tem de ser terminada primeiro.'
        );

        return [['escola_id' => $escola->id, 'motorista_id' => $motorista->id], $parte];
    }

    /** @return array{0: array, 1: ParteLigacao} */
    private function matricula(User $user, array $dados): array
    {
        $transporte = [];

        if ($user->temPapel(Papel::GestorEscola)) {
            $escola = $this->escolaGerida($user);
            $estudante = $this->utilizador($dados, Papel::Estudante)->estudante;
            $transporte = DadosDeTransporte::validar($escola, $dados);
            $parte = ParteLigacao::Escola;
        } elseif ($user->temPapel(Papel::Estudante)) {
            $escola = $this->escola($dados);
            $estudante = $user->estudante;
            $parte = ParteLigacao::Estudante;
        } elseif ($user->temPapel(Papel::Encarregado)) {
            $escola = $this->escola($dados);
            $estudante = $this->utilizador($dados, Papel::Estudante)->estudante;
            if (! PartesDaLigacao::falaPeloEstudante($user, $estudante->id)) {
                throw ValidationException::withMessages([
                    'username' => 'Só pode pedir matrícula para estudantes a seu cargo.',
                ]);
            }
            $parte = ParteLigacao::Estudante;
        } else {
            $this->naoPode();
        }

        abort_if(
            Matricula::where('estudante_id', $estudante->id)->aceites()->exists(),
            409,
            'O estudante já está matriculado numa escola. A matrícula actual tem de ser terminada primeiro.'
        );

        return [['escola_id' => $escola->id, 'estudante_id' => $estudante->id] + $transporte, $parte];
    }

    /** @return array{0: array, 1: ParteLigacao} */
    private function encarregadoEstudante(User $user, array $dados): array
    {
        if ($user->temPapel(Papel::Encarregado)) {
            $encarregado = $user->encarregado;
            $estudante = $this->utilizador($dados, Papel::Estudante)->estudante;
            $parte = ParteLigacao::Encarregado;
        } elseif ($user->temPapel(Papel::Estudante)) {
            $encarregado = $this->utilizador($dados, Papel::Encarregado)->encarregado;
            $estudante = $user->estudante;
            $parte = ParteLigacao::Estudante;
        } else {
            $this->naoPode();
        }

        return [[
            'encarregado_id' => $encarregado->id,
            'estudante_id' => $estudante->id,
            'parentesco' => $dados['parentesco'] ?? null,
        ], $parte];
    }

    private function utilizador(array $dados, Papel $papel): User
    {
        $username = mb_strtolower(ltrim((string) ($dados['username'] ?? ''), '@'));
        $relacao = $papel->value; // motorista | estudante | encarregado

        $user = $username === '' ? null : User::where('username', $username)
            ->where('papel', $papel)
            ->where('ativo', true)
            ->whereHas($relacao)
            ->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'username' => "Não existe nenhum utilizador activo com o papel {$papel->rotulo()} e este username.",
            ]);
        }

        return $user;
    }

    private function escola(array $dados): Escola
    {
        $escola = empty($dados['escola_id']) ? null : Escola::where('ativo', true)->find($dados['escola_id']);

        if (! $escola) {
            throw ValidationException::withMessages(['escola_id' => 'A escola não existe ou não está activa.']);
        }

        return $escola;
    }

    private function escolaGerida(User $user): Escola
    {
        $escola = $user->gestao?->escola;
        abort_unless($escola?->ativo, 403, __('auth.sem_permissao'));

        return $escola;
    }

    private function naoPode(): never
    {
        abort(403, 'O seu perfil não pode fazer este tipo de pedido.');
    }
}
