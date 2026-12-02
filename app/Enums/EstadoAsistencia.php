<?php

namespace App\Enums;

/** RA-03: las faltas cuentan para el DPI; las justificadas no; las tardanzas, según el reglamento (config). */
enum EstadoAsistencia: string
{
    use EnumValues;

    case PRESENTE = 'presente';
    case TARDANZA = 'tardanza';
    case FALTA = 'falta';
    case JUSTIFICADA = 'justificada';

    public function label(): string
    {
        return match ($this) {
            self::PRESENTE => 'Presente',
            self::TARDANZA => 'Tardanza',
            self::FALTA => 'Falta',
            self::JUSTIFICADA => 'Falta justificada',
        };
    }

    public function sigla(): string
    {
        return match ($this) {
            self::PRESENTE => 'P',
            self::TARDANZA => 'T',
            self::FALTA => 'F',
            self::JUSTIFICADA => 'J',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::PRESENTE => 'success',
            self::TARDANZA => 'warning',
            self::FALTA => 'danger',
            self::JUSTIFICADA => 'info',
        };
    }
}
