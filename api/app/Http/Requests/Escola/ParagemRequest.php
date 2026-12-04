<?php

namespace App\Http\Requests\Escola;

use Illuminate\Foundation\Http\FormRequest;

class ParagemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $criar = $this->isMethod('post');
        $obrigatorio = $criar ? 'required' : 'sometimes';

        $regras = [
            'nome' => [$obrigatorio, 'string', 'min:2', 'max:100'],
            'latitude' => [$obrigatorio, 'numeric', 'between:-90,90'],
            'longitude' => [$obrigatorio, 'numeric', 'between:-180,180'],
        ];

        if ($criar) {
            // Posição onde inserir (1 = primeira). Sem ela, vai para o fim.
            // Para mudar a ordem depois usa-se /paragens/ordenar.
            $regras['ordem'] = ['sometimes', 'integer', 'min:1'];
        }

        return $regras;
    }
}
