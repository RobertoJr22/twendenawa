<?php

namespace App\Actions\Viagens;

use App\Enums\EstadoLigacao;
use App\Enums\EstadoViagem;
use App\Enums\TipoViagem;
use App\Events\ViagemActualizada;
use App\Models\Atribuicao;
use App\Models\EscolaMotorista;
use App\Models\Motorista;
use App\Models\Viagem;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Abrir → (embarques) → iniciar → (embarques/desembarques) → terminar.
 * Uma viagem em preparação também pode ser cancelada.
 */
class CicloDaViagem
{
    public function __construct(private MovimentarEstudante $movimentar) {}

    /** Abre a viagem de hoje (ida ou regresso) com a atribuição activa do motorista. */
    public function abrir(Motorista $motorista, TipoViagem $tipo): Viagem
    {
        $atribuicao = Atribuicao::activas()
            ->where('motorista_id', $motorista->id)
            ->whereDate('inicio', '<=', today())
            ->first();
        abort_unless($atribuicao, 409, 'Não tem nenhuma atribuição activa. Fale com a escola.');

        abort_unless(
            EscolaMotorista::where('escola_id', $atribuicao->escola_id)->where('motorista_id', $motorista->id)
                ->where('estado', EstadoLigacao::Aceite)->exists()
                && $atribuicao->escola->ativo,
            409,
            'Não está ligado à escola desta atribuição.'
        );

        abort_if(
            Viagem::activas()->where('motorista_id', $motorista->id)->exists(),
            409,
            'Já tem uma viagem aberta. Termine-a primeiro.'
        );

        try {
            $viagem = Viagem::create([
                'escola_id' => $atribuicao->escola_id,
                'atribuicao_id' => $atribuicao->id,
                'motorista_id' => $motorista->id,
                'veiculo_id' => $atribuicao->veiculo_id,
                'rota_id' => $atribuicao->rota_id,
                'turno_id' => $atribuicao->turno_id,
                'tipo' => $tipo,
                'data' => today()->toDateString(),
                'estado' => EstadoViagem::Preparacao,
            ]);
            ViagemActualizada::dispatch($viagem);

            return $viagem;
        } catch (UniqueConstraintViolationException) {
            abort(409, $tipo === TipoViagem::Ida
                ? 'A viagem de ida de hoje já foi feita.'
                : 'A viagem de regresso de hoje já foi feita.');
        }
    }

    /** Arranca. Não antes de X minutos da hora do turno; depois da hora é permitido (fica o atraso). */
    public function iniciar(Viagem $viagem): Viagem
    {
        abort_unless($viagem->estado === EstadoViagem::Preparacao, 409, 'A viagem não está em preparação.');

        $prevista = $viagem->loadMissing('turno')->horaPrevista();
        $minimo = $prevista?->copy()->subMinutes(config('twendenawa.viagem.antecedencia_minutos'));
        abort_if(
            $minimo && now()->lt($minimo),
            409,
            "Ainda é cedo: só pode iniciar esta viagem a partir das {$minimo->format('H:i')}."
        );

        $viagem->update(['estado' => EstadoViagem::EmCurso, 'iniciada_em' => now()]);
        ViagemActualizada::dispatch($viagem);

        return $viagem;
    }

    /** Chegada. Quem ainda estiver a bordo é dado como desembarcado (e os encarregados avisados). */
    public function terminar(Viagem $viagem): Viagem
    {
        abort_unless($viagem->estado === EstadoViagem::EmCurso, 409, 'A viagem não está em curso.');

        $aBordo = DB::transaction(function () use ($viagem) {
            $aBordo = $viagem->embarques()->whereNotNull('embarcou_em')->whereNull('desembarcou_em')->get();
            $viagem->update(['estado' => EstadoViagem::Concluida, 'terminada_em' => now()]);

            return $aBordo;
        });

        foreach ($aBordo as $embarque) {
            $this->movimentar->desembarcar($viagem, $embarque->estudante_id, terminando: true);
        }
        ViagemActualizada::dispatch($viagem);

        return $viagem;
    }

    public function cancelar(Viagem $viagem): Viagem
    {
        abort_unless($viagem->estado === EstadoViagem::Preparacao, 409, 'Só se pode cancelar uma viagem que ainda não arrancou.');
        abort_if(
            $viagem->embarques()->whereNotNull('embarcou_em')->whereNull('desembarcou_em')->exists(),
            409,
            'Há estudantes a bordo. Registe o desembarque antes de cancelar.'
        );

        $viagem->update(['estado' => EstadoViagem::Cancelada, 'terminada_em' => now()]);
        ViagemActualizada::dispatch($viagem);

        return $viagem;
    }
}
