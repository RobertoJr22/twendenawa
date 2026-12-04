<?php

namespace App\Support;

use App\Models\Escola;
use App\Models\Paragem;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

/**
 * Rota, paragem e turno de uma matrícula: têm de ser da própria escola
 * e a paragem tem de pertencer à rota escolhida.
 */
class DadosDeTransporte
{
    public const CAMPOS = ['rota_id', 'paragem_id', 'turno_id'];

    /** Regras base (tipo); a pertença à escola é verificada em validar(). */
    public static function regras(): array
    {
        return [
            'rota_id' => ['sometimes', 'nullable', 'integer'],
            'paragem_id' => ['sometimes', 'nullable', 'integer'],
            'turno_id' => ['sometimes', 'nullable', 'integer'],
        ];
    }

    /**
     * @param  array<string, mixed>  $dados  só os campos enviados são considerados
     * @param  array<string, mixed>  $actuais  valores já guardados (para PATCH parcial)
     * @return array<string, ?int>
     */
    public static function validar(Escola $escola, array $dados, array $actuais = []): array
    {
        $enviados = Arr::only($dados, self::CAMPOS);
        $final = array_merge(Arr::only($actuais, self::CAMPOS), $enviados);
        $erros = [];

        // Mudar de rota sem indicar paragem deixa a paragem antiga inválida: limpa-se.
        if (array_key_exists('rota_id', $enviados) && ! array_key_exists('paragem_id', $enviados)) {
            $final['paragem_id'] = null;
        }

        // Só se verifica o que foi enviado (um valor antigo, ex. rota entretanto desactivada, não bloqueia outro campo).
        if (! empty($enviados['rota_id']) && ! $escola->rotas()->where('ativo', true)->whereKey($enviados['rota_id'])->exists()) {
            $erros['rota_id'] = 'A rota não existe nesta escola ou está desactivada.';
        }
        if (! empty($enviados['turno_id']) && ! $escola->turnos()->where('ativo', true)->whereKey($enviados['turno_id'])->exists()) {
            $erros['turno_id'] = 'O turno não existe nesta escola ou está desactivado.';
        }
        if (! empty($enviados['paragem_id'])) {
            $daRota = ! empty($final['rota_id'])
                && Paragem::whereKey($enviados['paragem_id'])->where('rota_id', $final['rota_id'])->exists();
            if (! $daRota) {
                $erros['paragem_id'] = 'A paragem tem de pertencer à rota escolhida.';
            }
        }

        if ($erros) {
            throw ValidationException::withMessages($erros);
        }

        $resultado = $enviados;
        if (array_key_exists('rota_id', $enviados)) {
            $resultado['paragem_id'] = $final['paragem_id'] ?? null;
        }

        return $resultado;
    }
}
