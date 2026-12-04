<?php

namespace App\Actions\Viagens;

use App\Enums\EstadoViagem;
use App\Events\PosicaoRegistada;
use App\Models\Posicao;
use App\Models\Viagem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Guarda as posições enviadas pela app do motorista (uma ou várias, se esteve sem rede),
 * transmite a mais recente em tempo real e verifica se o veículo se aproxima de alguma paragem.
 */
class RegistarPosicoes
{
    public function __construct(private AvisarAproximacao $aproximacao) {}

    /** @param  list<array{latitude: float, longitude: float, velocidade?: ?float, precisao?: ?float, registada_em?: ?string}>  $posicoes */
    public function executar(Viagem $viagem, array $posicoes): Posicao
    {
        abort_unless($viagem->estado === EstadoViagem::EmCurso, 409, 'A viagem não está em curso.');

        $linhas = collect($posicoes)
            ->map(fn (array $p) => [
                'viagem_id' => $viagem->id,
                'latitude' => $p['latitude'],
                'longitude' => $p['longitude'],
                'velocidade' => $p['velocidade'] ?? null,
                'precisao' => $p['precisao'] ?? null,
                'registada_em' => isset($p['registada_em']) ? Carbon::parse($p['registada_em']) : now(),
            ])
            ->sortBy('registada_em')
            ->values();

        DB::transaction(fn () => Posicao::insert($linhas->map(fn ($l) => [
            ...$l, 'registada_em' => $l['registada_em']->toDateTimeString(),
        ])->all()));

        // A mais recente da viagem (um lote antigo, enviado depois de estar sem rede, não a substitui).
        $ultima = $viagem->posicoes()->latest('registada_em')->latest('id')->first();

        PosicaoRegistada::dispatch($ultima, $viagem->escola_id);
        $this->aproximacao->executar($viagem, $ultima);

        return $ultima;
    }
}
