<?php

namespace App\Actions\Ligacoes;

use App\Enums\ParteLigacao;
use App\Enums\TipoLigacao;
use App\Models\User;
use App\Notifications\LigacaoActualizada;
use App\Support\PartesDaLigacao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Notification;

/** Notifica o lado que não fez a acção (nunca o próprio autor). */
class AvisarOutroLado
{
    public function executar(Model $ligacao, User $autor, ParteLigacao $parteDoAutor): void
    {
        $tipo = TipoLigacao::doModelo($ligacao);
        [$a, $b] = $tipo->partes();
        $outra = $parteDoAutor === $a ? $b : $a;

        $destinatarios = PartesDaLigacao::utilizadores($ligacao, $outra)
            ->reject(fn (User $u) => $u->is($autor));

        if ($destinatarios->isEmpty()) {
            return;
        }

        // Quando é a escola a agir, o aviso fala em nome da escola.
        $quem = $parteDoAutor === ParteLigacao::Escola ? $ligacao->escola->nome : $autor->nome;

        Notification::send($destinatarios, new LigacaoActualizada($tipo, $ligacao->id, $ligacao->estado, $quem));
    }
}
