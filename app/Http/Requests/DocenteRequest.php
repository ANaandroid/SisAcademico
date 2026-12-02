<?php

namespace App\Http\Requests;

use App\Enums\CondicionDocente;
use App\Models\Docente;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DocenteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // la ruta exige Administrador o Jefe de Unidad Académica
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'dni' => preg_replace('/\D/', '', (string) $this->input('dni')),
            'email' => mb_strtolower(trim((string) $this->input('email'))),
            'nombres' => trim(preg_replace('/\s+/', ' ', (string) $this->input('nombres'))),
            'apellidos' => trim(preg_replace('/\s+/', ' ', (string) $this->input('apellidos'))),
        ]);
    }

    public function rules(): array
    {
        $docente = $this->route('docente');
        $userId = $docente instanceof Docente ? $docente->user_id : null;

        return [
            'dni' => ['required', 'digits:8', Rule::unique('docentes', 'dni')->ignore($docente)],
            'nombres' => ['required', 'string', 'max:80', "regex:/^[\pL\s'.-]+$/u"],
            'apellidos' => ['required', 'string', 'max:80', "regex:/^[\pL\s'.-]+$/u"],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'especialidad' => ['nullable', 'string', 'max:120'],
            'condicion' => ['required', Rule::enum(CondicionDocente::class)],
            'telefono' => ['nullable', 'regex:/^9\d{8}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombres.regex' => 'El nombre solo admite letras y espacios.',
            'apellidos.regex' => 'Los apellidos solo admiten letras y espacios.',
            'telefono.regex' => 'El celular debe tener 9 dígitos y empezar con 9.',
            'dni.unique' => 'Ya hay un docente registrado con ese DNI.',
            'email.unique' => 'Ese correo ya pertenece a otra cuenta.',
        ];
    }

    public function attributes(): array
    {
        return ['dni' => 'DNI', 'email' => 'correo', 'condicion' => 'condición', 'telefono' => 'celular'];
    }
}
