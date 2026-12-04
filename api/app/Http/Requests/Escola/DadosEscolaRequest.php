<?php

namespace App\Http\Requests\Escola;

use App\Support\Telefone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Dados da escola. Em POST (admin cria) os campos principais são obrigatórios;
 * em PATCH (admin ou gestor actualiza) só se valida o que vier.
 */
class DadosEscolaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // a autorização é feita na rota (papel / policy)
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('telefone') && Telefone::valido($this->telefone)) {
            $this->merge(['telefone' => Telefone::normalizar($this->telefone)]);
        }
    }

    public function rules(): array
    {
        $obrigatorio = $this->isMethod('post') ? 'required' : 'sometimes';
        $escolaId = $this->route('escola')?->id;

        return [
            'nome' => [$obrigatorio, 'string', 'min:3', 'max:150'],
            'nif' => ['sometimes', 'nullable', 'string', 'max:20', Rule::unique('escolas', 'nif')->ignore($escolaId)],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'telefone' => [$obrigatorio, 'string', 'regex:/^\+\d{8,15}$/'],
            'bairro_id' => [$obrigatorio, 'integer', Rule::exists('bairros', 'id')],
            'morada' => ['sometimes', 'nullable', 'string', 'max:255'],
            'latitude' => ['sometimes', 'nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['sometimes', 'nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
        ];
    }

    public function messages(): array
    {
        return ['telefone.regex' => 'O telefone não é válido.'];
    }

    public function attributes(): array
    {
        return ['bairro_id' => 'bairro', 'nif' => 'NIF'];
    }
}
