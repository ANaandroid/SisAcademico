<?php

namespace App\Enums;

/** RA-01 y RA-03: situación del estudiante en el curso. */
enum CondicionNota: string
{
    use EnumValues;

    case PENDIENTE = 'pendiente';
    case APROBADO = 'aprobado';
    case DESAPROBADO = 'desaprobado';
    case DPI = 'dpi';

    public function label(): string
    {
        return match ($this) {
            self::PENDIENTE => 'Pendiente',
            self::APROBADO => 'Aprobado',
            self::DESAPROBADO => 'Desaprobado',
            self::DPI => 'DPI',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::PENDIENTE => 'secondary',
            self::APROBADO => 'success',
            self::DESAPROBADO => 'danger',
            self::DPI => 'dark',
        };
    }
}
