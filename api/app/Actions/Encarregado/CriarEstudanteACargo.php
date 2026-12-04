<?php

namespace App\Actions\Encarregado;

use App\Enums\EstadoLigacao;
use App\Enums\Papel;
use App\Enums\ParteLigacao;
use App\Models\EncarregadoEstudante;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** O encarregado cria o perfil de um estudante sem conta; a ligação entre os dois nasce aceite. */
class CriarEstudanteACargo
{
    public function executar(User $encarregado, array $dados): EncarregadoEstudante
    {
        return DB::transaction(function () use ($encarregado, $dados) {
            $user = User::create([
                'nome' => $dados['nome'],
                'username' => User::gerarUsername($dados['nome']),
                'papel' => Papel::Estudante,
                'ativo' => true,
            ]);

            $estudante = $user->estudante()->create([
                'data_nascimento' => $dados['data_nascimento'],
                'sexo' => $dados['sexo'],
                'endereco' => $dados['endereco'] ?? null,
                'criado_por_id' => $encarregado->id,
            ]);

            return EncarregadoEstudante::create([
                'encarregado_id' => $encarregado->encarregado->id,
                'estudante_id' => $estudante->id,
                'parentesco' => $dados['parentesco'] ?? null,
                'estado' => EstadoLigacao::Aceite,
                'solicitado_por' => ParteLigacao::Encarregado,
                'solicitado_por_user_id' => $encarregado->id,
                'respondido_em' => now(),
            ]);
        });
    }
}
