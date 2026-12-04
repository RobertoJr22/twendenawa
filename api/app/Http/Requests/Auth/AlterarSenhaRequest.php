<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class AlterarSenhaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'senha_actual' => ['required', 'string', 'current_password:sanctum'],
            'password' => ['required', 'confirmed', 'different:senha_actual', Password::min(8)->letters()->numbers()],
        ];
    }
}
