<?php

namespace App\Actions\Escola;

use App\Models\Atribuicao;
use App\Models\Escola;
use App\Models\EscolaMotorista;
use App\Models\Motorista;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * A escola entrega a um motorista ligado um veículo, uma rota e um turno.
 * - motorista ligado à escola (ligação aceite) e com a carta válida;
 * - veículo, rota e turno da escola e activos;
 * - o motorista só tem uma atribuição activa; o veículo só uma por turno.
 */
class CriarAtribuicao
{
    public function executar(Escola $escola, array $dados): Atribuicao
    {
        $erros = [];

        $ligado = EscolaMotorista::where('escola_id', $escola->id)
            ->where('motorista_id', $dados['motorista_id'])
            ->aceites()
            ->exists();
        $motorista = $ligado ? Motorista::find($dados['motorista_id']) : null;

        if (! $motorista) {
            $erros['motorista_id'] = 'O motorista não está ligado a esta escola.';
        } elseif ($motorista->carta_validade?->isPast()) {
            $erros['motorista_id'] = 'A carta de condução do motorista está expirada.';
        }
        if (! $escola->veiculos()->where('ativo', true)->whereKey($dados['veiculo_id'])->exists()) {
            $erros['veiculo_id'] = 'O veículo não existe nesta escola ou está desactivado.';
        }
        if (! $escola->rotas()->where('ativo', true)->whereKey($dados['rota_id'])->exists()) {
            $erros['rota_id'] = 'A rota não existe nesta escola ou está desactivada.';
        }
        if (! $escola->turnos()->where('ativo', true)->whereKey($dados['turno_id'])->exists()) {
            $erros['turno_id'] = 'O turno não existe nesta escola ou está desactivado.';
        }
        if ($erros) {
            throw ValidationException::withMessages($erros);
        }

        return DB::transaction(function () use ($escola, $dados) {
            abort_if(
                Atribuicao::activas()->where('motorista_id', $dados['motorista_id'])->lockForUpdate()->exists(),
                409,
                'O motorista já tem uma atribuição activa. Termine-a primeiro.'
            );
            abort_if(
                Atribuicao::activas()->where('veiculo_id', $dados['veiculo_id'])
                    ->where('turno_id', $dados['turno_id'])->lockForUpdate()->exists(),
                409,
                'O veículo já está atribuído a outro motorista neste turno.'
            );

            return $escola->atribuicoes()->create([
                'motorista_id' => $dados['motorista_id'],
                'veiculo_id' => $dados['veiculo_id'],
                'rota_id' => $dados['rota_id'],
                'turno_id' => $dados['turno_id'],
                'inicio' => $dados['inicio'] ?? now()->toDateString(),
            ]);
        });
    }
}
