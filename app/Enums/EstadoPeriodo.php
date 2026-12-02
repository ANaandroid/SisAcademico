<?php

namespace App\Enums;

enum EstadoPeriodo: string
{
    use EnumValues;

    case ACTIVO = 'activo';
    case INACTIVO = 'inactivo';
    case CERRADO = 'cerrado';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVO => 'Activo',
            self::INACTIVO => 'Inactivo',
            self::CERRADO => 'Cerrado',
        };
    }
}
