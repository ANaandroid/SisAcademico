<?php

namespace Database\Seeders;

use App\Enums\CondicionDocente;
use App\Enums\Rol;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Datos de demostración para desarrollo local (no se ejecuta en producción). Contraseña de todos: Academico2026 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->error('El seeder de demostración no se ejecuta en producción.');

            return;
        }

        $clave = 'Academico2026';
        User::updateOrCreate(['email' => 'admin@academico.test'], ['name' => 'Administrador', 'password' => $clave, 'role' => Rol::ADMIN, 'estado' => true]);
        User::updateOrCreate(['email' => 'jefe@academico.test'], ['name' => 'Rosa Huamán Ccama', 'password' => $clave, 'role' => Rol::JEFE_ACADEMICO, 'estado' => true]);

        $docentes = [
            ['40000001', 'Julio César', 'Mamani Quispe', 'Redes y comunicaciones', CondicionDocente::NOMBRADO],
            ['40000002', 'María Elena', 'Condori Huillca', 'Base de datos', CondicionDocente::NOMBRADO],
            ['40000003', 'Edwin', 'Ccahuana Puma', 'Desarrollo de software', CondicionDocente::CONTRATADO],
            ['40000004', 'Lucía', 'Choque Apaza', 'Comunicación y empleabilidad', CondicionDocente::CONTRATADO],
        ];
        foreach ($docentes as $i => [$dni, $nombres, $apellidos, $especialidad, $condicion]) {
            $usuario = User::updateOrCreate(['email' => 'docente'.($i + 1).'@academico.test'], [
                'name' => $nombres.' '.$apellidos, 'password' => $clave, 'role' => Rol::DOCENTE, 'estado' => true,
            ]);
            $usuario->docente()->updateOrCreate([], compact('dni', 'nombres', 'apellidos', 'especialidad', 'condicion'));
        }
    }
}
