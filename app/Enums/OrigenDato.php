<?php

namespace App\Enums;

enum OrigenDato: string
{
    use EnumValues;

    case MATRICULA = 'matricula';
    case LOCAL = 'local';

    public function label(): string
    {
        return match ($this) {
            self::MATRICULA => 'Sistema de Matrículas',
            self::LOCAL => 'Registro local',
        };
    }
}
