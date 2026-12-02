<?php

namespace App\Services;

use App\Models\Auditoria;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** RNF-08: registro de las acciones críticas. */
class AuditoriaService
{
    /**
     * @param  Model|string  $entidad  modelo afectado, o el nombre de la entidad si no hay un registro concreto
     * @param  User|null  $usuario  quién actúa; por defecto el usuario autenticado
     */
    public function registrar(string $accion, Model|string $entidad, ?string $detalle = null, ?User $usuario = null): Auditoria
    {
        return Auditoria::create([
            // En la API el autenticado es un ClienteApi (no un usuario): su nombre va en el detalle.
            'user_id' => $usuario?->id ?? (auth()->user() instanceof User ? auth()->id() : null),
            'accion' => $accion,
            'entidad' => is_string($entidad) ? $entidad : class_basename($entidad),
            'entidad_id' => is_string($entidad) ? null : $entidad->getKey(),
            'detalle' => $detalle,
        ]);
    }

    /** Campos que nunca se escriben en la auditoría (solo se indica que cambiaron). */
    private const SENSIBLES = ['password', 'remember_token'];

    private const IGNORADOS = ['updated_at', 'created_at'];

    /**
     * Resumen legible de lo que cambió en el último save(): «rol: tesoreria → admin; contraseña cambiada».
     * Null si no cambió nada relevante.
     */
    public function cambios(Model $modelo): ?string
    {
        // Valores anteriores con los casts del modelo (booleanos, enums, fechas), igual que los nuevos.
        $previo = $modelo->newInstance()->setRawAttributes($modelo->getPrevious());
        $partes = [];
        foreach (array_keys($modelo->getChanges()) as $campo) {
            if (in_array($campo, self::IGNORADOS, true)) {
                continue;
            }
            if (in_array($campo, self::SENSIBLES, true)) {
                $partes[] = $campo === 'password' ? 'contraseña cambiada' : null;

                continue;
            }
            $partes[] = $campo.': '.$this->texto($previo->getAttribute($campo)).' → '.$this->texto($modelo->getAttribute($campo));
        }
        $partes = array_values(array_filter($partes));

        return $partes === [] ? null : implode('; ', $partes);
    }

    /** Registra la acción solo si hubo cambios relevantes. */
    public function registrarCambios(string $accion, Model $modelo): void
    {
        if ($detalle = $this->cambios($modelo)) {
            $this->registrar($accion, $modelo, $detalle);
        }
    }

    private function texto(mixed $valor): string
    {
        return match (true) {
            $valor === null || $valor === '' => '—',
            $valor instanceof \BackedEnum => (string) $valor->value,
            is_bool($valor) => $valor ? 'sí' : 'no',
            default => mb_strimwidth((string) $valor, 0, 80, '…'),
        };
    }
}
