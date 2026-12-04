<?php

namespace App\Support;

use App\Models\Posicao;
use App\Models\Viagem;

/** O percurso GPS de uma viagem, com a distância percorrida. */
class Trajecto
{
    /** @return array{pontos: list<array>, distancia_km: float, total_pontos: int} */
    public static function daViagem(Viagem $viagem, ?int $limite = null): array
    {
        $q = $viagem->posicoes()->orderBy('registada_em')->orderBy('id');
        $posicoes = $limite
            ? $q->reorder()->orderByDesc('registada_em')->orderByDesc('id')->limit($limite)->get()->reverse()->values()
            : $q->get();

        $metros = 0.0;
        $anterior = null;
        foreach ($posicoes as $p) {
            if ($anterior) {
                $metros += Distancia::metros($anterior->latitude, $anterior->longitude, $p->latitude, $p->longitude);
            }
            $anterior = $p;
        }

        return [
            'pontos' => $posicoes->map(fn (Posicao $p) => [
                'latitude' => $p->latitude,
                'longitude' => $p->longitude,
                'velocidade' => $p->velocidade,
                'registada_em' => $p->registada_em->toIso8601String(),
            ])->all(),
            'distancia_km' => round($metros / 1000, 2),
            'total_pontos' => $posicoes->count(),
        ];
    }
}
