<?php

namespace App\Enums;

/** RA-06: ciclo de vida de una asignación (y de sus notas). */
enum EstadoAsignacion: string
{
    use EnumValues;

    case ABIERTA = 'abierta';
    case CERRADA = 'cerrada';
    case APROBADA = 'aprobada';
    case ENVIADA = 'enviada';

    public function label(): string
    {
        return match ($this) {
            self::ABIERTA => 'Abierta',
            self::CERRADA => 'Notas cerradas',
            self::APROBADA => 'Acta aprobada',
            self::ENVIADA => 'Enviada a Matrícula',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::ABIERTA => 'primary',
            self::CERRADA => 'warning',
            self::APROBADA => 'info',
            self::ENVIADA => 'success',
        };
    }
}
