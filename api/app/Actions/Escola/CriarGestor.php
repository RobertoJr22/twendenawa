<?php

namespace App\Actions\Escola;

use App\Enums\Papel;
use App\Models\Escola;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Cria a conta de um gestor e liga-a à escola. */
class CriarGestor
{
    /** @param  array{nome: string, email: string, password: string, telefone?: ?string, cargo?: ?string}  $dados */
    public function executar(Escola $escola, array $dados): User
    {
        return DB::transaction(function () use ($escola, $dados) {
            $user = User::create([
                'nome' => $dados['nome'],
                'username' => User::gerarUsername($dados['nome']),
                'email' => $dados['email'],
                'password' => $dados['password'],
                'telefone' => $dados['telefone'] ?? null,
                'papel' => Papel::GestorEscola,
                'ativo' => $escola->ativo,
            ]);

            $escola->gestores()->attach($user->id, ['cargo' => $dados['cargo'] ?? null]);

            return $user;
        });
    }
}
