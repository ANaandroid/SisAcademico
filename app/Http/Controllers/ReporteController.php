<?php

namespace App\Http\Controllers;

use App\Models\Periodo;
use App\Models\Programa;
use App\Services\Academico\ReporteService;
use App\Services\AuditoriaService;
use App\Support\Csv;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

/** RF-A17: reportes de la Unidad Académica en pantalla, PDF y CSV (Excel). */
class ReporteController extends Controller
{
    public function __construct(private ReporteService $reportes, private AuditoriaService $auditoria) {}

    public function index(): Response
    {
        return response()->view('reportes.index');
    }

    public function notas(Request $request): Response
    {
        $request->validate(['periodo_id' => ['nullable', 'integer'], 'programa_id' => ['nullable', 'integer'], 'ciclo' => ['nullable', 'integer', 'between:1,10'], 'formato' => ['nullable', Rule::in(['pdf', 'csv'])]]);
        [$periodos, $periodo] = $this->periodo($request);
        $programas = Programa::orderBy('nombre')->get();
        $programa = $programas->firstWhere('id', $request->integer('programa_id')) ?? $programas->first();
        $ciclo = $request->integer('ciclo') ?: 1;
        $datos = compact('periodos', 'periodo', 'programas', 'programa', 'ciclo') + ($periodo && $programa ? $this->reportes->consolidado($periodo, $programa, $ciclo) : ['cursos' => collect(), 'filas' => [], 'oficiales' => [], 'resumen' => []]);
        $titulo = 'consolidado-'.Str::slug(($periodo->nombre ?? '').'-'.($programa->nombre ?? '').'-ciclo-'.$ciclo);

        return match ($request->input('formato')) {
            'pdf' => $this->pdf('pdf.consolidado', $datos, $titulo, 'Consolidado de notas', 'landscape'),
            'csv' => $this->csv($titulo, 'Consolidado de notas',
                array_merge(['DNI', 'Estudiante'], $datos['cursos']->map(fn ($c) => $c->nombre.(($datos['oficiales'][$c->id] ?? false) ? '' : ' (provisional)'))->all(), ['Promedio', 'Cursos desaprobados']),
                array_map(fn ($f) => array_merge([Csv::dni($f['dni']), $f['estudiante']], $datos['cursos']->map(fn ($c) => array_key_exists($c->id, $f['notas']) ? ($f['notas'][$c->id] ?? '') : 'NM')->all(), [$f['promedio'], $f['desaprobados']]), $datos['filas'])),
            default => response()->view('reportes.notas', $datos),
        };
    }

    public function carga(Request $request): Response
    {
        $request->validate(['periodo_id' => ['nullable', 'integer'], 'formato' => ['nullable', Rule::in(['pdf', 'csv'])]]);
        [$periodos, $periodo] = $this->periodo($request);
        $datos = ['periodos' => $periodos, 'periodo' => $periodo, 'filas' => $periodo ? $this->reportes->cargaDocente($periodo) : [], 'maxima' => (int) config('academico.reglas.carga_horaria_maxima')];
        $titulo = 'carga-docente-'.Str::slug($periodo->nombre ?? '');

        return match ($request->input('formato')) {
            'pdf' => $this->pdf('pdf.carga', $datos, $titulo, 'Carga docente'),
            'csv' => $this->csv($titulo, 'Carga docente',
                ['DNI', 'Docente', 'Condición', 'Curso', 'Sección', 'Programa', 'Ciclo', 'Horas semanales del curso', 'Estado', 'Total horas del docente', 'Horas en horario', 'Excede el máximo'],
                collect($datos['filas'])->flatMap(fn ($f) => collect($f['cursos'] ?: [null])->map(fn ($c) => [
                    Csv::dni($f['docente']->dni), $f['docente']->nombreCompleto(), $f['docente']->condicion?->label(),
                    $c['nombre'] ?? '', $c['seccion'] ?? '', $c['programa'] ?? '', $c['ciclo'] ?? '', $c['horas'] ?? '', isset($c['estado']) ? $c['estado']->label() : 'Sin cursos',
                    $f['horas'], $f['horas_horario'], $f['excede'] ? 'Sí' : 'No',
                ]))->all()),
            default => response()->view('reportes.carga', $datos),
        };
    }

    public function asistencia(Request $request): Response
    {
        $request->validate(['periodo_id' => ['nullable', 'integer'], 'programa_id' => ['nullable', 'integer'], 'formato' => ['nullable', Rule::in(['pdf', 'csv'])]]);
        [$periodos, $periodo] = $this->periodo($request);
        $programas = Programa::orderBy('nombre')->pluck('nombre', 'id');
        $programaId = $request->integer('programa_id') ?: null;
        $datos = ['periodos' => $periodos, 'periodo' => $periodo, 'programas' => $programas, 'programaId' => $programaId,
            'filas' => $periodo ? $this->reportes->asistencia($periodo, $programaId) : [], 'maxima' => (int) config('academico.reglas.inasistencia_maxima')];
        $titulo = 'asistencia-'.Str::slug(($periodo->nombre ?? '').($programaId ? '-'.$programas[$programaId] : ''));

        return match ($request->input('formato')) {
            'pdf' => $this->pdf('pdf.asistencia', $datos, $titulo, 'Asistencia por curso', 'landscape'),
            'csv' => $this->csv($titulo, 'Asistencia por curso',
                ['Programa', 'Ciclo', 'Curso', 'Sección', 'Docente', 'DNI', 'Estudiante', 'Sesiones', 'Presente', 'Tardanza', 'Falta', 'Justificada', '% inasistencia', 'DPI'],
                collect($datos['filas'])->flatMap(fn ($f) => collect($f['detalle'])->map(fn ($d) => [
                    $f['asignacion']->curso->programa->nombre, $f['asignacion']->curso->ciclo, $f['asignacion']->curso->nombre, $f['asignacion']->seccion, $f['asignacion']->docente->nombreCompleto(),
                    Csv::dni($d['dni']), $d['estudiante'], $d['sesiones'], $d['presente'], $d['tardanza'], $d['falta'], $d['justificada'], $d['porcentaje'], $d['dpi'] ? 'Sí' : 'No',
                ]))->all()),
            default => response()->view('reportes.asistencia', $datos),
        };
    }

    /** @return array{0: Collection<int, Periodo>, 1: ?Periodo} */
    private function periodo(Request $request): array
    {
        $periodos = Periodo::orderByDesc('fecha_inicio')->get();

        return [$periodos, $periodos->firstWhere('id', $request->integer('periodo_id')) ?? $periodos->first(fn ($p) => $p->estaActivo()) ?? $periodos->first()];
    }

    private function pdf(string $vista, array $datos, string $archivo, string $reporte, string $orientacion = 'portrait'): Response
    {
        abort_unless($datos['periodo'], 404);
        $this->auditoria->registrar('descargar_reporte', $reporte, "PDF · {$archivo}");

        return Pdf::loadView($vista, $datos + ['institucion' => config('academico.institucion'), 'generado' => now(), 'reglas' => config('academico.reglas')])
            ->setPaper('a4', $orientacion)->setOption('enable_font_subsetting', true)->stream($archivo.'.pdf');
    }

    /** @param  list<string>  $columnas @param  list<array<int, mixed>>  $filas */
    private function csv(string $archivo, string $reporte, array $columnas, array $filas): Response
    {
        $this->auditoria->registrar('exportar_reporte', $reporte, 'CSV · '.$archivo.' · '.count($filas).' fila(s)');

        return Csv::descargar($archivo.'.csv', $columnas, $filas);
    }
}
