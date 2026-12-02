<?php

namespace App\Enums;

enum EstadoSilabo: string
{
    use EnumValues;

    case PENDIENTE = 'pendiente';
    case APROBADO = 'aprobado';
    case OBSERVADO = 'observado';

    public function label(): string
    {
        return match ($this) {
            self::PENDIENTE => 'Por revisar',
            self::APROBADO => 'Aprobado',
            self::OBSERVADO => 'Observado',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::PENDIENTE => 'warning',
            self::APROBADO => 'success',
            self::OBSERVADO => 'danger',
        };
    }
}
