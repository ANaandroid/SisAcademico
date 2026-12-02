<?php

namespace App\Enums;

enum TipoMatriculado: string
{
    use EnumValues;

    case REGULAR = 'regular';
    case REPITENCIA = 'repitencia';

    public function label(): string
    {
        return match ($this) {
            self::REGULAR => 'Regular',
            self::REPITENCIA => 'Repitencia',
        };
    }
}
