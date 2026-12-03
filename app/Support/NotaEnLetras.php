<?php

namespace App\Support;

/** Nota vigesimal en letras, como en las actas oficiales (15 → «quince»). */
final class NotaEnLetras
{
    private const PALABRAS = ['cero', 'uno', 'dos', 'tres', 'cuatro', 'cinco', 'seis', 'siete', 'ocho', 'nueve', 'diez',
        'once', 'doce', 'trece', 'catorce', 'quince', 'dieciséis', 'diecisiete', 'dieciocho', 'diecinueve', 'veinte'];

    public static function de(int $nota): string
    {
        return self::PALABRAS[$nota] ?? (string) $nota;
    }
}
