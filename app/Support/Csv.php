<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CSV para Excel (igual criterio que el Sistema de Matrículas, RF-28): UTF-8 con BOM, separador coma,
 * decimales con punto y protección contra inyección de fórmulas en los textos.
 */
class Csv
{
    private const BOM = "\xEF\xBB\xBF";

    /**
     * @param  list<string>  $columnas
     * @param  iterable<array<int, mixed>>  $filas
     */
    public static function descargar(string $nombreArchivo, array $columnas, iterable $filas): StreamedResponse
    {
        return response()->streamDownload(function () use ($columnas, $filas) {
            $salida = fopen('php://output', 'w');
            fwrite($salida, self::BOM);
            fputcsv($salida, array_map(self::celda(...), $columnas), ',', '"', '');
            foreach ($filas as $fila) {
                fputcsv($salida, array_map(self::celda(...), $fila), ',', '"', '');
            }
            fclose($salida);
        }, $nombreArchivo, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Conserva los ceros iniciales del DNI al abrir en Excel. */
    public static function dni(string $dni): string
    {
        return '="'.preg_replace('/\D/', '', $dni).'"';
    }

    public static function celda(mixed $valor): string
    {
        if ($valor === null) {
            return '';
        }
        if (is_int($valor) || is_float($valor)) {
            return (string) $valor;
        }
        $valor = trim((string) $valor);
        // El DNI ya viene como ="…" (fórmula segura generada aquí).
        if (preg_match('/^="\d*"$/', $valor)) {
            return $valor;
        }

        return preg_match('/^[=+\-@\t\r]/', $valor) ? "'".$valor : $valor;
    }
}
