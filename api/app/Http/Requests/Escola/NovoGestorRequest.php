<?php

namespace App\Http\Requests\Escola;

use App\Support\Telefone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Um gestor (ou o admin) acrescenta outro gestor à escola. */
class NovoGestorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->email)) {
            $this->merge(['email' => mb_strtolower(trim($this->email))]);
        }
        if ($this->has('telefone') && Telefone::valido($this->telefone)) {
            $this->merge(['telefone' => Telefone::normalizar($this->telefone)]);
        }
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'min:3', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', Password::min(8)->letters()->numbers()],
            'telefone' => ['nullable', 'string', 'regex:/^\+\d{8,15}$/'],
            'cargo' => ['nullable', 'string', 'max:60'],
        ];
    }

    public function messages(): array
    {
        return ['telefone.regex' => 'O telefone não é válido.'];
    }
}
