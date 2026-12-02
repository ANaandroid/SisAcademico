<?php

namespace App\Enums;

enum CondicionDocente: string
{
    use EnumValues;

    case NOMBRADO = 'nombrado';
    case CONTRATADO = 'contratado';

    public function label(): string
    {
        return match ($this) {
            self::NOMBRADO => 'Nombrado',
            self::CONTRATADO => 'Contratado',
        };
    }
}
