<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Escola\DadosEscolaRequest;
use App\Support\Telefone;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Admin cria a escola e, ao mesmo tempo, a conta do primeiro gestor. */
class CriarEscolaRequest extends DadosEscolaRequest
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $gestor = (array) $this->input('gestor', []);
        if (isset($gestor['email']) && is_string($gestor['email'])) {
            $gestor['email'] = mb_strtolower(trim($gestor['email']));
        }
        if (isset($gestor['telefone']) && Telefone::valido($gestor['telefone'])) {
            $gestor['telefone'] = Telefone::normalizar($gestor['telefone']);
        }
        $this->merge(['gestor' => $gestor]);
    }

    public function rules(): array
    {
        return parent::rules() + [
            'gestor' => ['required', 'array'],
            'gestor.nome' => ['required', 'string', 'min:3', 'max:120'],
            'gestor.email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'gestor.password' => ['required', Password::min(8)->letters()->numbers()],
            'gestor.telefone' => ['nullable', 'string', 'regex:/^\+\d{8,15}$/'],
            'gestor.cargo' => ['nullable', 'string', 'max:60'],
        ];
    }

    public function attributes(): array
    {
        return parent::attributes() + [
            'gestor.nome' => 'nome do gestor',
            'gestor.email' => 'email do gestor',
            'gestor.password' => 'senha do gestor',
            'gestor.telefone' => 'telefone do gestor',
        ];
    }
}
