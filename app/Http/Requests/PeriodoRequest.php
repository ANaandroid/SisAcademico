<?php

namespace App\Http\Requests;

use App\Enums\EstadoPeriodo;
use App\Models\Periodo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PeriodoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'regex:/^\d{4}-(I{1,2}|[12])$/', Rule::unique('periodos', 'nombre')->ignore($this->route('periodo'))],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after:fecha_inicio'],
            'estado' => ['required', Rule::enum(EstadoPeriodo::class)],
        ];
    }

    /** Solo un período activo a la vez (el que usan las asignaciones y el docente). */
    public function after(): array
    {
        return [function (Validator $v) {
            if ($this->input('estado') !== EstadoPeriodo::ACTIVO->value) {
                return;
            }
            $otro = Periodo::activo()->when($this->route('periodo'), fn ($q, $p) => $q->whereKeyNot($p->id))->value('nombre');
            if ($otro) {
                $v->errors()->add('estado', "Ya está activo el período {$otro}. Desactívelo primero.");
            }
        }];
    }

    public function messages(): array
    {
        return ['nombre.regex' => 'Use el formato año-semestre, por ejemplo 2027-1.'];
    }
}
