<?php

namespace App\Actions\Viagens;

use App\Enums\TipoViagem;
use App\Models\Posicao;
use App\Models\User;
use App\Models\Viagem;
use App\Notifications\ChegadaProxima;
use App\Support\Distancia;
use App\Support\EstudantesEsperados;
use App\Support\PartesDaLigacao;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

/**
 * Quando o veículo fica a menos de X metros da paragem de um estudante, avisa (uma só vez por viagem):
 * - na ida, quem ainda não embarcou nem avisou que falta;
 * - no regresso, quem vai a bordo.
 */
class AvisarAproximacao
{
    public function executar(Viagem $viagem, Posicao $posicao): void
    {
        $raio = (int) config('twendenawa.viagem.raio_aproximacao_metros');

        foreach (EstudantesEsperados::lista($viagem) as ['matricula' => $matricula, 'embarque' => $embarque, 'ausencia' => $ausencia]) {
            $paragem = $matricula->paragem;
            if (! $paragem) {
                continue;
            }

            $interessa = $viagem->tipo === TipoViagem::Ida
                ? ! $embarque?->embarcou_em && ! $embarque?->ausente && ! $ausencia
                : $embarque?->estaABordo();
            if (! $interessa) {
                continue;
            }

            $metros = Distancia::metros($posicao->latitude, $posicao->longitude, $paragem->latitude, $paragem->longitude);
            if ($metros > $raio) {
                continue;
            }

            // Uma só vez por estudante e viagem
            if (! Cache::add("aproximacao:{$viagem->id}:{$matricula->estudante_id}", true, now()->addHours(12))) {
                continue;
            }

            $estudante = $matricula->estudante;
            $destinatarios = PartesDaLigacao::utilizadoresDoEstudante($estudante)->filter(fn (?User $u) => $u && $u->ativo);

            Notification::send($destinatarios, new ChegadaProxima(
                $viagem->id, $viagem->tipo, $estudante->id, $estudante->user->nome, $paragem->nome, (int) round($metros, -1),
            ));
        }
    }
}
