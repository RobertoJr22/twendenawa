<?php

namespace App\Http\Requests\Escola;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Criar (com paragens opcionais) ou actualizar uma rota. As paragens são geridas depois em /paragens. */
class RotaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $criar = $this->isMethod('post');
        $escola = $this->route('escola');
        $rota = $this->route('rota');

        $regras = [
            'nome' => [$criar ? 'required' : 'sometimes', 'string', 'min:2', 'max:100',
                Rule::unique('rotas', 'nome')->where('escola_id', $escola->id)->ignore($rota?->id)],
            'descricao' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'ativo' => ['sometimes', 'boolean'],
        ];

        if ($criar) {
            $regras += [
                'paragens' => ['sometimes', 'array', 'max:100'],
                'paragens.*.nome' => ['required', 'string', 'min:2', 'max:100'],
                'paragens.*.latitude' => ['required', 'numeric', 'between:-90,90'],
                'paragens.*.longitude' => ['required', 'numeric', 'between:-180,180'],
            ];
        }

        return $regras;
    }

    public function messages(): array
    {
        return ['nome.unique' => 'A escola já tem uma rota com este nome.'];
    }
}
