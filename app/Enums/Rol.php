<?php

namespace App\Enums;

enum Rol: string
{
    use EnumValues;

    case ADMIN = 'admin';
    case JEFE_ACADEMICO = 'jefe_academico';
    case DOCENTE = 'docente';

    public function label(): string
    {
        return match ($this) {
            self::ADMIN => 'Administrador',
            self::JEFE_ACADEMICO => 'Jefe de Unidad Académica',
            self::DOCENTE => 'Docente',
        };
    }
}
