<?php

namespace App\Http\Requests\Encarregado;

use App\Enums\Sexo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CriarEstudanteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'min:3', 'max:120'],
            'data_nascimento' => ['required', 'date', 'before:today', 'after:-25 years'],
            'sexo' => ['required', Rule::enum(Sexo::class)],
            'endereco' => ['nullable', 'string', 'max:255'],
            'parentesco' => ['nullable', 'string', 'max:30'],
        ];
    }
}
