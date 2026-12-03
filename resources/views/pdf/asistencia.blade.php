<!doctype html>
<html lang="es"><head><meta charset="utf-8"><title>Asistencia por curso</title>@include('pdf._reporte_estilos')</head><body>
<footer>{{ $institucion }} · Asistencia por curso generada el {{ $generado->format('d/m/Y H:i') }}</footer>
<div class="cab"><h1>{{ $institucion }} · ASISTENCIA POR CURSO</h1><div class="muted">Período lectivo {{ $periodo->nombre }}{{ $programaId ? ' · '.$programas[$programaId] : '' }} · Límite de inasistencias {{ $maxima }} %</div></div>
<table class="grilla">
    <thead><tr><th class="c">N.º</th><th>Programa</th><th class="c">Ciclo</th><th>Curso</th><th class="c">Secc.</th><th>Docente</th><th class="c">Sesiones</th><th class="c">Estud.</th><th class="c">Asistencia</th><th class="c">En riesgo</th><th class="c">DPI</th></tr></thead>
    <tbody>
    @forelse ($filas as $n => $f)
        @php $a = $f['asignacion']; @endphp
        <tr class="{{ $n % 2 ? 'par' : '' }}"><td class="c">{{ $n + 1 }}</td><td>{{ $a->curso->programa->nombre }}</td><td class="c">{{ $a->curso->ciclo }}</td><td>{{ $a->curso->nombre }}</td><td class="c">{{ $a->seccion }}</td>
            <td>{{ $a->docente->nombreCompleto() }}</td><td class="c">{{ $f['sesiones'] }}</td><td class="c">{{ $f['estudiantes'] }}</td>
            <td class="c">{{ $f['asistencia'] === null ? '—' : str_replace('.', ',', (string) $f['asistencia']).' %' }}</td><td class="c">{{ $f['riesgo'] }}</td><td class="c {{ $f['dpi'] ? 'baja' : '' }}">{{ $f['dpi'] }}</td></tr>
    @empty
        <tr><td colspan="11" class="c">No hay cursos asignados.</td></tr>
    @endforelse
    </tbody>
</table>
<div class="nota">Asistencia = promedio de asistencia de los estudiantes con sesiones registradas. En riesgo = dos tercios o más del límite sin llegar a DPI. DPI = desaprobado por inasistencia (nota 00).</div>
</body></html>
