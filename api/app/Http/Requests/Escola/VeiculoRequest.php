<?php

namespace App\Http\Requests\Escola;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VeiculoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // "ld-01-23-ab" / "LD 01 23 AB" → "LD-01-23-AB"
        if (is_string($this->matricula)) {
            $this->merge(['matricula' => mb_strtoupper(preg_replace('/[\s-]+/', '-', trim($this->matricula)))]);
        }
        if (is_string($this->vin)) {
            $this->merge(['vin' => mb_strtoupper(trim($this->vin))]);
        }
    }

    public function rules(): array
    {
        $obrigatorio = $this->isMethod('post') ? 'required' : 'sometimes';
        $veiculo = $this->route('veiculo');

        return [
            'modelo_id' => [$obrigatorio, 'integer', Rule::exists('modelos', 'id')],
            'matricula' => [$obrigatorio, 'string', 'max:20', 'regex:/^[A-Z0-9]+(-[A-Z0-9]+)*$/',
                Rule::unique('veiculos', 'matricula')->ignore($veiculo?->id)],
            'vin' => ['sometimes', 'nullable', 'string', 'size:17', 'regex:/^[A-HJ-NPR-Z0-9]{17}$/',
                Rule::unique('veiculos', 'vin')->ignore($veiculo?->id)],
            'capacidade' => [$obrigatorio, 'integer', 'between:1,100'],
            'cor' => ['sometimes', 'nullable', 'string', 'max:30'],
            'ativo' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'matricula.regex' => 'A matrícula não é válida.',
            'matricula.unique' => 'Já existe um veículo com esta matrícula.',
            'vin.regex' => 'O VIN não é válido.',
        ];
    }

    public function attributes(): array
    {
        return ['modelo_id' => 'modelo', 'vin' => 'VIN'];
    }
}
