<?php

namespace App\Http\Requests\Auth;

use App\Enums\Papel;
use App\Enums\Sexo;
use App\Support\Telefone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Password;

/**
 * Registo público. O papel é escolhido pelo cliente, mas só entre os papéis
 * públicos (motorista, estudante, encarregado): admin e gestor nunca se registam aqui.
 */
class RegistoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => is_string($this->email) ? mb_strtolower(trim($this->email)) : $this->email,
            'username' => is_string($this->username) ? mb_strtolower(trim($this->username)) : $this->username,
            'bi' => is_string($this->bi) ? strtoupper(trim($this->bi)) : $this->bi,
            'telefone' => Telefone::valido($this->telefone) ? Telefone::normalizar($this->telefone) : $this->telefone,
        ]);
    }

    public function rules(): array
    {
        $papel = Papel::tryFrom((string) $this->input('papel'));

        $regras = [
            'papel' => ['required', Rule::in(array_map(fn (Papel $p) => $p->value, Papel::publicos()))],
            'nome' => ['required', 'string', 'min:3', 'max:120'],
            'username' => ['nullable', 'string', 'min:3', 'max:50', 'regex:/^[a-z0-9._]+$/', Rule::unique('users', 'username')],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'telefone' => [$papel === Papel::Estudante ? 'nullable' : 'required', 'string', $this->regraTelefone()],
        ];

        return $regras + match ($papel) {
            Papel::Motorista => [
                'data_nascimento' => ['required', 'date', 'before_or_equal:'.now()->subYears(18)->toDateString()],
                'bi' => ['required', 'string', $this->regraBi(), Rule::unique('motoristas', 'bi')],
                'sexo' => ['required', new Enum(Sexo::class)],
                'endereco' => ['nullable', 'string', 'max:255'],
                'carta_numero' => ['required', 'string', 'max:30', Rule::unique('motoristas', 'carta_numero')],
                'carta_validade' => ['required', 'date', 'after:today'],
            ],
            Papel::Estudante => [
                'data_nascimento' => ['required', 'date', 'before:today'],
                'sexo' => ['required', new Enum(Sexo::class)],
                'endereco' => ['nullable', 'string', 'max:255'],
            ],
            Papel::Encarregado => [
                'data_nascimento' => ['nullable', 'date', 'before_or_equal:'.now()->subYears(18)->toDateString()],
                'bi' => ['nullable', 'string', $this->regraBi(), Rule::unique('encarregados', 'bi')],
                'sexo' => ['nullable', new Enum(Sexo::class)],
                'endereco' => ['nullable', 'string', 'max:255'],
            ],
            default => [],
        };
    }

    public function messages(): array
    {
        return [
            'papel.in' => 'Só é possível registar como motorista, estudante ou encarregado.',
            'data_nascimento.before_or_equal' => 'É preciso ter pelo menos 18 anos.',
            'bi.regex' => 'O BI deve ter o formato 000000000LA000 (9 dígitos, 2 letras, 3 dígitos).',
            'username.regex' => 'O nome de utilizador só pode ter letras minúsculas, números, ponto e _.',
            'telefone.regex' => 'O telefone não é válido.',
        ];
    }

    /** BI angolano: 9 dígitos, 2 letras (província) e 3 dígitos. */
    private function regraBi(): string
    {
        return 'regex:/^\d{9}[A-Z]{2}\d{3}$/';
    }

    private function regraTelefone(): string
    {
        return 'regex:/^\+\d{8,15}$/';
    }
}
