<?php

namespace App\Services\Academico;

use App\Enums\CondicionNota;

/** Resultado de un estudiante en un curso (lo calcula CalculoNotasService). */
final readonly class ResultadoNota
{
    public function __construct(
        public ?float $promedio,          // ponderado, con 2 decimales; null si faltan notas o los pesos no suman 100 %
        public ?int $notaFinal,           // entero 0–20 (≥ 0,5 sube); 0 si DPI
        public float $inasistencia,       // % de faltas computables
        public CondicionNota $condicion,
        public bool $puedeRecuperar,      // RA-04: desaprobado con nota final dentro del rango
        public int $notasFaltantes,
    ) {}
}
