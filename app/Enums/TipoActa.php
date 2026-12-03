<?php

namespace App\Enums;

enum TipoActa: string
{
    use EnumValues;

    case REGULAR = 'regular';
    case RECUPERACION = 'recuperacion';
    case RECTIFICATORIA = 'rectificatoria';

    public function label(): string
    {
        return match ($this) {
            self::REGULAR => 'Regular',
            self::RECUPERACION => 'Recuperación',
            self::RECTIFICATORIA => 'Rectificatoria',
        };
    }

    public function titulo(): string
    {
        return match ($this) {
            self::REGULAR => 'ACTA DE EVALUACIÓN',
            self::RECUPERACION => 'ACTA DE EVALUACIÓN DE RECUPERACIÓN',
            self::RECTIFICATORIA => 'ACTA RECTIFICATORIA DE EVALUACIÓN',
        };
    }

    /** Sufijo del código del acta (ACTA-2026-2-13-A-R1). */
    public function sufijo(): string
    {
        return match ($this) {
            self::REGULAR => 'R',
            self::RECUPERACION => 'REC',
            self::RECTIFICATORIA => 'RECT',
        };
    }
}
