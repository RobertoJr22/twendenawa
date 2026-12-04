<?php

namespace App\Http\Requests\Escola;

use Illuminate\Foundation\Http\FormRequest;

/** A pertença à escola e as regras de negócio são verificadas em CriarAtribuicao. */
class AtribuicaoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'motorista_id' => ['required', 'integer'],
            'veiculo_id' => ['required', 'integer'],
            'rota_id' => ['required', 'integer'],
            'turno_id' => ['required', 'integer'],
            /** Data de início; por omissão hoje. */
            'inicio' => ['nullable', 'date', 'after_or_equal:today'],
        ];
    }

    public function attributes(): array
    {
        return ['motorista_id' => 'motorista', 'veiculo_id' => 'veículo', 'rota_id' => 'rota', 'turno_id' => 'turno'];
    }
}
