<?php

namespace App\Console\Commands;

use App\Enums\Rol;
use App\Models\User;
use App\Services\AuditoriaService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Crea el primer Administrador (o reactiva uno existente con una contraseña nueva).
 * La contraseña temporal se muestra una sola vez: cámbiela al ingresar en «Cambiar contraseña».
 */
class CrearAdministrador extends Command
{
    protected $signature = 'academico:admin {email : Correo del administrador} {nombre=Administrador : Nombre que se muestra}';

    protected $description = 'Crea el primer Administrador con una contraseña temporal';

    public function handle(AuditoriaService $auditoria): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));
        if (Validator::make(['email' => $email], ['email' => 'required|email'])->fails()) {
            $this->error('El correo no es válido.');

            return self::FAILURE;
        }

        $existente = User::where('email', $email)->first();
        if ($existente && $existente->role !== Rol::ADMIN) {
            $this->error('Ese correo ya pertenece a una cuenta de '.$existente->role->label().'.');

            return self::FAILURE;
        }

        $temporal = Str::password(12, symbols: false);
        $usuario = User::updateOrCreate(['email' => $email], [
            'name' => trim((string) $this->argument('nombre')) ?: 'Administrador',
            'password' => $temporal,
            'role' => Rol::ADMIN,
            'estado' => true,
        ]);
        $auditoria->registrar($usuario->wasRecentlyCreated ? 'crear_administrador' : 'restablecer_administrador', $usuario, $email.' (por consola)');

        $this->info("Administrador {$email} listo. Contraseña temporal (cópiela ahora y cámbiela al ingresar):");
        $this->line($temporal);

        return self::SUCCESS;
    }
}
