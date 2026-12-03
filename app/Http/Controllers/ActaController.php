<?php

namespace App\Http\Controllers;

use App\Enums\EstadoActa;
use App\Enums\Rol;
use App\Enums\TipoActa;
use App\Exceptions\ReglaNegocioException;
use App\Http\Requests\MotivoRequest;
use App\Http\Requests\RectificarRequest;
use App\Models\Acta;
use App\Models\Asignacion;
use App\Models\Periodo;
use App\Services\Academico\ActaService;
use App\Services\Academico\EnvioActaService;
use App\Services\Academico\RecuperacionService;
use App\Support\NotaEnLetras;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** RF-A14 y RA-06: cierre de notas (docente), revisión y envío de actas (Unidad Académica). */
class ActaController extends Controller
{
    public function __construct(private ActaService $actas, private EnvioActaService $envio) {}

    /** Bandeja de la Unidad Académica. */
    public function index(Request $request): View
    {
        $periodos = Periodo::orderByDesc('fecha_inicio')->get();
        $periodo = $periodos->firstWhere('id', $request->integer('periodo_id')) ?? $periodos->first(fn ($p) => $p->estaActivo()) ?? $periodos->first();
        $estado = EstadoActa::tryFrom($request->string('estado')->toString());
        $tipo = TipoActa::tryFrom($request->string('tipo')->toString());

        $actas = Acta::with(['asignacion.curso.programa', 'asignacion.docente', 'asignacion.periodo', 'asignacion.curso', 'revisor'])
            ->whereHas('asignacion', fn ($q) => $q->where('periodo_id', $periodo?->id ?? 0))
            ->when($estado, fn ($q, $e) => $q->where('estado', $e->value))
            ->when($tipo, fn ($q, $t) => $q->where('tipo', $t->value))
            ->latest('id')->paginate(25)->withQueryString();

        return view('actas.index', compact('periodos', 'periodo', 'estado', 'tipo', 'actas'));
    }

    /** Pestaña «Actas» del registro del curso: vista previa del cierre y actas del curso. */
    public function curso(Asignacion $asignacion, RecuperacionService $recuperacion): View
    {
        $this->authorize('ver', $asignacion);
        $asignacion->load(['periodo', 'curso.programa', 'docente', 'horarios', 'actas.revisor']);

        return view('actas.curso', [
            'asignacion' => $asignacion,
            'problemas' => $asignacion->estaAbierta() ? $this->actas->problemasDeCierre($asignacion) : [],
            'puedeCerrar' => auth()->user()->can('editar', $asignacion),
            'elegibles' => $recuperacion->elegibles($asignacion),
            'notasRecuperacion' => $recuperacion->notas($asignacion),
            'recuperacionAbierta' => $recuperacion->abierta($asignacion) && auth()->user()->can('recuperar', $asignacion),
            'rango' => [config('academico.reglas.recuperacion_desde'), config('academico.reglas.recuperacion_hasta')],
        ]);
    }

    public function cerrar(Request $request, Asignacion $asignacion): RedirectResponse
    {
        $this->authorize('editar', $asignacion);
        try {
            $acta = $this->actas->cerrarNotas($asignacion, $request->user());
        } catch (ReglaNegocioException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('actas.curso', $asignacion)->with('success', "Notas cerradas. El acta {$acta->codigo} pasó a la Unidad Académica para su aprobación.");
    }

    public function aprobar(Request $request, Acta $acta): RedirectResponse
    {
        try {
            $this->actas->aprobar($acta, $request->user());
        } catch (ReglaNegocioException $e) {
            return back()->with('error', $e->getMessage());
        }
        if (! $acta->esEnviable()) {
            return back()->with('success', "Acta {$acta->codigo} aprobada. Es de un curso local: no se envía al Sistema de Matrículas.");
        }
        try {
            $this->envio->enviar($acta);
        } catch (ReglaNegocioException $e) {
            return back()->with('error', "Acta {$acta->codigo} aprobada, pero no se envió: {$e->getMessage()} Se reintentará automáticamente; también puede usar «Reintentar envío».");
        }

        return back()->with('success', "Acta {$acta->codigo} aprobada y enviada al Sistema de Matrículas.");
    }

    public function observar(MotivoRequest $request, Acta $acta): RedirectResponse
    {
        try {
            $this->actas->observar($acta, $request->user(), $request->input('motivo'));
        } catch (ReglaNegocioException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Acta {$acta->codigo} observada: el curso volvió al docente para que corrija.");
    }

    public function enviar(Acta $acta): RedirectResponse
    {
        try {
            $this->envio->enviar($acta);
        } catch (ReglaNegocioException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Acta {$acta->codigo} enviada al Sistema de Matrículas.");
    }

    /** RA-06: formulario de la rectificatoria (solo gestión). */
    public function rectificar(Asignacion $asignacion): View
    {
        $asignacion->load(['periodo', 'curso.programa', 'docente', 'horarios']);
        $vigentes = $this->actas->vigentes($asignacion);
        abort_if($vigentes === [], 404, 'El curso no tiene un acta aprobada.');

        return view('actas.rectificar', ['asignacion' => $asignacion, 'vigentes' => $vigentes]);
    }

    public function guardarRectificacion(RectificarRequest $request, Asignacion $asignacion): RedirectResponse
    {
        try {
            $acta = $this->actas->rectificar($asignacion, $request->user(), $request->input('notas'), $request->input('motivo'));
        } catch (ReglaNegocioException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
        $destino = redirect()->route('actas.index', ['periodo_id' => $asignacion->periodo_id]);
        if (! $acta->esEnviable()) {
            return $destino->with('success', "Acta rectificatoria {$acta->codigo} emitida (curso local: no se envía).");
        }
        try {
            $this->envio->enviar($acta);
        } catch (ReglaNegocioException $e) {
            return $destino->with('error', "Acta rectificatoria {$acta->codigo} emitida, pero no se envió: {$e->getMessage()} Se reintentará automáticamente.");
        }

        return $destino->with('success', "Acta rectificatoria {$acta->codigo} emitida y enviada al Sistema de Matrículas.");
    }

    public function pdf(Acta $acta): Response
    {
        $acta->load(['asignacion.periodo', 'asignacion.curso.programa', 'asignacion.docente', 'revisor', 'generador']);
        $this->authorize('ver', $acta->asignacion);

        return Pdf::loadView('pdf.acta', [
            'acta' => $acta, 'letras' => NotaEnLetras::class, 'institucion' => config('academico.institucion'),
            'aprobatoria' => (int) config('academico.reglas.nota_aprobatoria'),
            'jefe' => $acta->revisor?->tieneRol(Rol::JEFE_ACADEMICO, Rol::ADMIN) ? $acta->revisor : null,
        ])->setPaper('a4')->setOption('enable_font_subsetting', true)->stream($acta->codigo.'.pdf');
    }
}
