<?php

namespace App\Models;

use App\Enums\Rol;
use App\Mail\Aviso;
use App\Services\NotificacionService;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Log;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'estado'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Rol::class,
            'estado' => 'boolean',
        ];
    }

    /** Correo de recuperación en español con la plantilla del sistema. */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        try {
            NotificacionService::enviar($this->email, new Aviso(
                'Restablecer contraseña',
                $this->name,
                ['Recibimos una solicitud para restablecer la contraseña de su cuenta.', 'El enlace vence en '.config('auth.passwords.users.expire').' minutos.'],
                route('password.reset', ['token' => $token, 'email' => $this->email]),
                'Crear nueva contraseña',
                'Si usted no lo solicitó, ignore este correo: su contraseña no cambiará.',
            ));
        } catch (\Throwable $e) {
            Log::error('No se pudo enviar el correo de recuperación', ['user' => $this->id, 'error' => $e->getMessage()]);
        }
    }

    public function docente(): HasOne
    {
        return $this->hasOne(Docente::class);
    }

    public function tieneRol(Rol|string ...$roles): bool
    {
        foreach ($roles as $rol) {
            $rol = $rol instanceof Rol ? $rol : Rol::from($rol);
            if ($this->role === $rol) {
                return true;
            }
        }

        return false;
    }
}
