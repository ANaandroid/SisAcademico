<?php

namespace App\Enums;

enum EstadoEstudiante: string
{
    use EnumValues;

    case ACTIVO = 'activo';
    case INACTIVO = 'inactivo';
    case EGRESADO = 'egresado';
    case RETIRADO = 'retirado';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVO => 'Activo',
            self::INACTIVO => 'Inactivo',
            self::EGRESADO => 'Egresado',
            self::RETIRADO => 'Retirado',
        };
    }
}
