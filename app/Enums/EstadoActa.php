<?php

namespace App\Enums;

/** RA-06: borrador (por aprobar) → aprobada → enviada a Matrícula; u observada (vuelve al docente). */
enum EstadoActa: string
{
    use EnumValues;

    case BORRADOR = 'borrador';
    case OBSERVADA = 'observada';
    case APROBADA = 'aprobada';
    case ENVIADA = 'enviada';

    public function label(): string
    {
        return match ($this) {
            self::BORRADOR => 'Por aprobar',
            self::OBSERVADA => 'Observada',
            self::APROBADA => 'Aprobada',
            self::ENVIADA => 'Enviada a Matrícula',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::BORRADOR => 'warning',
            self::OBSERVADA => 'danger',
            self::APROBADA => 'info',
            self::ENVIADA => 'success',
        };
    }
}
