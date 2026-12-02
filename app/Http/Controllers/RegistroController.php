<?php

namespace App\Http\Controllers;

use App\Enums\CondicionNota;
use App\Models\Asignacion;
use App\Services\Academico\AsistenciaService;
use App\Services\Academico\CalculoNotasService;
use App\Services\Academico\CalificacionService;
use App\Services\AuditoriaService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/** RF-A13: registro auxiliar de evaluación y asistencia en PDF. */
class RegistroController extends Controller
{
    public function pdf(Asignacion $asignacion, CalificacionService $calificaciones, AsistenciaService $asistencia, CalculoNotasService $calculo, AuditoriaService $auditoria): Response
    {
        $this->authorize('ver', $asignacion);
        $asignacion->load(['periodo', 'curso.programa', 'docente', 'horarios', 'evaluaciones']);
        $resultados = $calculo->calcular($asignacion);
        $conteo = collect(CondicionNota::cases())->mapWithKeys(fn ($c) => [$c->value => collect($resultados)->filter(fn ($r) => $r->condicion === $c)->count()]);

        $pdf = Pdf::loadView('pdf.registro_auxiliar', [
            'asignacion' => $asignacion,
            'estudiantes' => $asignacion->estudiantes(),
            'grilla' => $calificaciones->grilla($asignacion),
            'asistencia' => $asistencia->resumen($asignacion),
            'sesiones' => $asignacion->sesiones()->count(),
            'resultados' => $resultados,
            'conteo' => $conteo,
            'reglas' => config('academico.reglas'),
            'institucion' => config('academico.institucion'),
            'generado' => now(),
        ])->setPaper('a4', 'landscape')->setOption('enable_font_subsetting', true); // solo los caracteres usados: PDF liviano
        $auditoria->registrar('descargar_registro', $asignacion, $asignacion->descripcion());

        return $pdf->stream('registro-'.Str::slug($asignacion->curso->nombre.'-'.$asignacion->seccion.'-'.$asignacion->periodo->nombre).'.pdf');
    }
}
