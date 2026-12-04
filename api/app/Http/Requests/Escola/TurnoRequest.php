<?php

namespace App\Http\Requests\Escola;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class TurnoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $obrigatorio = $this->isMethod('post') ? 'required' : 'sometimes';
        $escola = $this->route('escola');
        $turno = $this->route('turno');

        return [
            'nome' => [$obrigatorio, 'string', 'min:2', 'max:50',
                Rule::unique('turnos', 'nome')->where('escola_id', $escola->id)->ignore($turno?->id)],
            'hora_ida' => [$obrigatorio, 'date_format:H:i'],
            'hora_regresso' => [$obrigatorio, 'date_format:H:i'],
            'ativo' => ['sometimes', 'boolean'],
        ];
    }

    /** O regresso tem de ser depois da ida (num PATCH parcial compara com o valor guardado). */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->hasAny(['hora_ida', 'hora_regresso'])) {
                return;
            }
            $turno = $this->route('turno');
            $ida = $this->input('hora_ida', $turno ? substr($turno->hora_ida, 0, 5) : null);
            $regresso = $this->input('hora_regresso', $turno ? substr($turno->hora_regresso, 0, 5) : null);

            if ($ida && $regresso && $regresso <= $ida) {
                $validator->errors()->add('hora_regresso', 'A hora de regresso tem de ser depois da hora de ida.');
            }
        }];
    }

    public function attributes(): array
    {
        return ['hora_ida' => 'hora de ida', 'hora_regresso' => 'hora de regresso'];
    }
}
