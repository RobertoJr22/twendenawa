<?php

namespace App\Http\Requests\Ligacoes;

use App\Enums\TipoLigacao;
use App\Support\DadosDeTransporte;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Ver a tabela em PedirLigacao para saber que campos cada perfil indica. */
class PedirLigacaoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tipo' => ['required', Rule::enum(TipoLigacao::class)],
            /** Username da outra pessoa (ou do estudante a cargo, para um encarregado pedir matrícula). */
            'username' => ['nullable', 'string', 'max:50'],
            'escola_id' => ['nullable', 'integer'],
            'parentesco' => ['nullable', 'string', 'max:30'],
        ] + DadosDeTransporte::regras();
    }

    public function tipo(): TipoLigacao
    {
        return TipoLigacao::from($this->validated('tipo'));
    }
}
