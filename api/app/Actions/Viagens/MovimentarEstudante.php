<?php

namespace App\Actions\Viagens;

use App\Enums\EstadoViagem;
use App\Events\EmbarqueRegistado;
use App\Models\Embarque;
use App\Models\User;
use App\Models\Viagem;
use App\Notifications\MovimentoDoEstudante;
use App\Support\EstudantesEsperados;
use App\Support\PartesDaLigacao;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * Embarque, desembarque e falta de um estudante numa viagem. Só para estudantes
 * matriculados na rota/turno da viagem. Cada movimento avisa o estudante e os encarregados.
 */
class MovimentarEstudante
{
    /** Embarca. Permitido em preparação (ex.: regresso, à porta da escola) e em curso. */
    public function embarcar(Viagem $viagem, int $estudanteId): Embarque
    {
        $this->exigirActiva($viagem);
        $embarque = $this->registo($viagem, $estudanteId);

        abort_if($embarque->embarcou_em !== null, 409, 'O estudante já embarcou nesta viagem.');

        $this->gravar($embarque->fill(['embarcou_em' => now(), 'ausente' => false]));
        $this->avisar($embarque, 'embarcou');

        return $embarque;
    }

    /** Desembarca (só com a viagem em curso, ou ao terminá-la). */
    public function desembarcar(Viagem $viagem, int $estudanteId, bool $terminando = false): Embarque
    {
        if (! $terminando) {
            abort_unless($viagem->estado === EstadoViagem::EmCurso, 409, 'A viagem não está em curso.');
        }
        $embarque = $this->registo($viagem, $estudanteId);

        abort_unless($embarque->estaABordo(), 409, 'O estudante não está a bordo.');

        $embarque->update(['desembarcou_em' => now()]);
        $this->avisar($embarque, 'desembarcou');

        return $embarque;
    }

    /** Marca que o estudante não apareceu. */
    public function marcarAusente(Viagem $viagem, int $estudanteId): Embarque
    {
        $this->exigirActiva($viagem);
        $embarque = $this->registo($viagem, $estudanteId);

        abort_if($embarque->embarcou_em !== null, 409, 'O estudante já embarcou nesta viagem.');
        abort_if($embarque->ausente, 409, 'O estudante já está marcado como ausente.');

        $this->gravar($embarque->fill(['ausente' => true]));
        $this->avisar($embarque, 'ausente');

        return $embarque;
    }

    /** Dois toques seguidos no mesmo estudante podem chegar ao mesmo tempo: o segundo recebe 409, não 500. */
    private function gravar(Embarque $embarque): void
    {
        try {
            $embarque->save();
        } catch (UniqueConstraintViolationException) {
            abort(409, 'Este movimento já foi registado. Actualize a lista.');
        }
    }

    private function exigirActiva(Viagem $viagem): void
    {
        abort_unless($viagem->estado->estaActiva(), 409, 'A viagem já terminou.');
    }

    private function registo(Viagem $viagem, int $estudanteId): Embarque
    {
        $matricula = EstudantesEsperados::esperado($viagem, $estudanteId);

        if (! $matricula) {
            throw ValidationException::withMessages([
                'estudante_id' => 'O estudante não está matriculado na rota e turno desta viagem.',
            ]);
        }

        return Embarque::firstOrNew(
            ['viagem_id' => $viagem->id, 'estudante_id' => $estudanteId],
            ['paragem_id' => $matricula->paragem_id]
        );
    }

    private function avisar(Embarque $embarque, string $evento): void
    {
        $embarque->loadMissing(['estudante.user', 'paragem', 'viagem']);
        $destinatarios = PartesDaLigacao::utilizadoresDoEstudante($embarque->estudante)
            ->filter(fn (?User $u) => $u && $u->ativo);

        Notification::send($destinatarios, new MovimentoDoEstudante($embarque, $evento));
        EmbarqueRegistado::dispatch($embarque, $evento, $embarque->viagem->escola_id);
    }
}
