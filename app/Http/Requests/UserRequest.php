<?php

namespace App\Http\Requests;

use App\Enums\Rol;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // la ruta ya exige el rol de Administrador
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->route('usuario'))],
            'password' => [$this->isMethod('post') ? 'required' : 'nullable', 'string', 'confirmed', Password::defaults()],
            'role' => ['required', Rule::in($this->rolesPermitidos())],
            'estado' => ['boolean'],
        ];
    }

    /**
     * Las cuentas de docente nacen en «Docentes» (necesitan su ficha con DNI): aquí no se crean
     * ni se convierte a nadie en docente, y un docente no cambia de rol.
     *
     * @return list<string>
     */
    private function rolesPermitidos(): array
    {
        $usuario = $this->route('usuario');
        if ($usuario instanceof User && $usuario->role === Rol::DOCENTE) {
            return [Rol::DOCENTE->value];
        }

        return array_values(array_diff(Rol::values(), [Rol::DOCENTE->value]));
    }

    /** El Administrador no se quita a sí mismo el acceso y siempre queda al menos un administrador activo. */
    public function after(): array
    {
        return [function (Validator $validator) {
            $usuario = $this->route('usuario');
            if (! $usuario instanceof User || $usuario->role !== Rol::ADMIN) {
                return;
            }
            $dejaDeSerAdmin = $this->input('role') !== Rol::ADMIN->value || ! $this->boolean('estado');
            if (! $dejaDeSerAdmin) {
                return;
            }
            if ($usuario->is($this->user())) {
                $validator->errors()->add('role', 'No puede quitarse a sí mismo el rol de Administrador ni desactivar su propia cuenta.');
            } elseif (! User::where('role', Rol::ADMIN->value)->where('estado', true)->whereKeyNot($usuario->id)->exists()) {
                $validator->errors()->add('role', 'Debe quedar al menos un Administrador activo.');
            }
        }];
    }

    public function messages(): array
    {
        return ['role.in' => 'Las cuentas de docente se crean y gestionan desde «Docentes».'];
    }

    public function attributes(): array
    {
        return ['name' => 'nombre', 'role' => 'rol', 'password' => 'contraseña'];
    }
}
