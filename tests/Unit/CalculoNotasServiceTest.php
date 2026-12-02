<?php

namespace Tests\Unit;

use App\Enums\CondicionNota;
use App\Services\Academico\CalculoNotasService;
use Tests\TestCase;

/** RA-01 a RA-04: promedio ponderado, redondeo, DPI, condición y recuperación. */
class CalculoNotasServiceTest extends TestCase
{
    private CalculoNotasService $calculo;

    private const PESOS = [1 => 30, 2 => 30, 3 => 40];

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculo = app(CalculoNotasService::class);
    }

    public function test_promedio_ponderado_y_aprobado(): void
    {
        $r = $this->calculo->resultado([1 => 14, 2 => 16, 3 => 15], self::PESOS, 0.0);

        $this->assertSame(15.0, $r->promedio); // 4,2 + 4,8 + 6,0
        $this->assertSame(15, $r->notaFinal);
        $this->assertSame(CondicionNota::APROBADO, $r->condicion);
        $this->assertFalse($r->puedeRecuperar);
    }

    public function test_redondeo_media_unidad_a_favor_del_estudiante(): void
    {
        $doce5 = $this->calculo->resultado([1 => 12, 2 => 13], [1 => 50, 2 => 50], 0.0);
        $this->assertSame(12.5, $doce5->promedio);
        $this->assertSame(13, $doce5->notaFinal);
        $this->assertSame(CondicionNota::APROBADO, $doce5->condicion);

        $doce49 = $this->calculo->resultado([1 => 13, 2 => 12, 3 => 12], [1 => 49, 2 => 50, 3 => 1], 0.0); // 12,49
        $this->assertSame(12.49, $doce49->promedio);
        $this->assertSame(12, $doce49->notaFinal);
        $this->assertSame(CondicionNota::DESAPROBADO, $doce49->condicion);
        $this->assertTrue($doce49->puedeRecuperar);
    }

    public function test_rango_de_recuperacion(): void
    {
        $this->assertTrue($this->calculo->resultado([1 => 10], [1 => 100], 0.0)->puedeRecuperar);
        $this->assertFalse($this->calculo->resultado([1 => 9], [1 => 100], 0.0)->puedeRecuperar);

        config(['academico.reglas.recuperacion_desde' => 8]);
        $this->assertTrue($this->calculo->resultado([1 => 9], [1 => 100], 0.0)->puedeRecuperar);
    }

    public function test_dpi_con_mas_del_30_por_ciento(): void
    {
        $dpi = $this->calculo->resultado([1 => 20, 2 => 20, 3 => 20], self::PESOS, 31.0);
        $this->assertSame(CondicionNota::DPI, $dpi->condicion);
        $this->assertSame(0, $dpi->notaFinal);
        $this->assertFalse($dpi->puedeRecuperar);

        // Justo el 30 % no es DPI.
        $this->assertSame(CondicionNota::APROBADO, $this->calculo->resultado([1 => 20, 2 => 20, 3 => 20], self::PESOS, 30.0)->condicion);
        // DPI aunque falten notas.
        $this->assertSame(CondicionNota::DPI, $this->calculo->resultado([], self::PESOS, 50.0)->condicion);
    }

    public function test_pendiente_si_faltan_notas_o_los_pesos_no_suman_100(): void
    {
        $falta = $this->calculo->resultado([1 => 15, 2 => 15], self::PESOS, 0.0);
        $this->assertSame(CondicionNota::PENDIENTE, $falta->condicion);
        $this->assertNull($falta->promedio);
        $this->assertSame(1, $falta->notasFaltantes);

        $this->assertSame(CondicionNota::PENDIENTE, $this->calculo->resultado([1 => 15, 2 => 15], [1 => 30, 2 => 30], 0.0)->condicion);
        $this->assertSame(CondicionNota::PENDIENTE, $this->calculo->resultado([], [], 0.0)->condicion);
    }
}
