<?php

namespace App\Http\Requests\Auth;

use App\Enums\Papel;
use App\Enums\Sexo;
use App\Support\Telefone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

/**
 * O próprio utilizador actualiza os seus dados. Papel, email e senha
 * não se mudam aqui (a senha tem endpoint próprio).
 */
class ActualizarPerfilRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('telefone') && Telefone::valido($this->telefone)) {
            $this->merge(['telefone' => Telefone::normalizar($this->telefone)]);
        }
        if (is_string($this->username)) {
            $this->merge(['username' => mb_strtolower(trim($this->username))]);
        }
    }

    public function rules(): array
    {
        $user = $this->user();

        $regras = [
            'nome' => ['sometimes', 'string', 'min:3', 'max:120'],
            'username' => ['sometimes', 'string', 'min:3', 'max:50', 'regex:/^[a-z0-9._]+$/',
                Rule::unique('users', 'username')->ignore($user->id)],
            'telefone' => ['sometimes', 'nullable', 'string', 'regex:/^\+\d{8,15}$/'],
        ];

        return $regras + match ($user->papel) {
            Papel::Motorista => [
                'endereco' => ['sometimes', 'nullable', 'string', 'max:255'],
                'carta_validade' => ['sometimes', 'date', 'after:today'],
            ],
            Papel::Estudante, Papel::Encarregado => [
                'endereco' => ['sometimes', 'nullable', 'string', 'max:255'],
                'sexo' => ['sometimes', new Enum(Sexo::class)],
            ],
            default => [],
        };
    }

    public function messages(): array
    {
        return [
            'username.regex' => 'O nome de utilizador só pode ter letras minúsculas, números, ponto e _.',
            'telefone.regex' => 'O telefone não é válido.',
        ];
    }
}
