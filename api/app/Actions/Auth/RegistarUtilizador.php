<?php

namespace App\Actions\Auth;

use App\Enums\Papel;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Cria o utilizador e o perfil do seu papel (motorista, estudante ou encarregado)
 * numa só transacção: ou fica tudo criado, ou nada.
 */
class RegistarUtilizador
{
    /** @param  array<string, mixed>  $dados  dados já validados */
    public function executar(array $dados): User
    {
        $papel = Papel::from($dados['papel']);

        return DB::transaction(function () use ($dados, $papel) {
            $user = User::create([
                'nome' => $dados['nome'],
                'username' => $dados['username'] ?? User::gerarUsername($dados['nome']),
                'email' => $dados['email'],
                'password' => $dados['password'],
                'telefone' => $dados['telefone'] ?? null,
                'papel' => $papel,
            ]);

            match ($papel) {
                Papel::Motorista => $user->motorista()->create(Arr::only($dados, [
                    'data_nascimento', 'bi', 'sexo', 'endereco', 'carta_numero', 'carta_validade',
                ])),
                Papel::Estudante => $user->estudante()->create(Arr::only($dados, [
                    'data_nascimento', 'sexo', 'endereco',
                ])),
                Papel::Encarregado => $user->encarregado()->create(Arr::only($dados, [
                    'data_nascimento', 'bi', 'sexo', 'endereco',
                ])),
            };

            return $user;
        });
    }
}
