<!doctype html>
<html lang="es"><head><meta charset="utf-8"><title>Carga docente</title>@include('pdf._reporte_estilos')</head><body>
<footer>{{ $institucion }} · Carga docente generada el {{ $generado->format('d/m/Y H:i') }}</footer>
<div class="cab"><h1>{{ $institucion }} · CARGA DOCENTE</h1><div class="muted">Período lectivo {{ $periodo->nombre }} · Máximo {{ $maxima }} horas semanales por docente</div></div>
<table class="grilla">
    <thead><tr><th class="c">N.º</th><th>Docente</th><th>Condición</th><th>Cursos (sección · ciclo · horas)</th><th class="c">Estud.</th><th class="c">Horas/sem.</th><th class="c">En horario</th></tr></thead>
    <tbody>
    @foreach ($filas as $n => $f)
        <tr class="{{ $n % 2 ? 'par' : '' }}"><td class="c">{{ $n + 1 }}</td><td>{{ $f['docente']->nombreCompleto() }}<br><span class="muted">DNI {{ $f['docente']->dni }}</span></td><td>{{ $f['docente']->condicion?->label() }}</td>
            <td>@forelse ($f['cursos'] as $c){{ $c['nombre'] }} ({{ $c['seccion'] }} · {{ $c['ciclo'] }}.º · {{ $c['horas'] }} h)<br>@empty<span class="muted">Sin cursos</span>@endforelse</td>
            <td class="c">{{ $f['estudiantes'] }}</td><td class="c b {{ $f['excede'] ? 'baja' : '' }}">{{ $f['horas'] }}{{ $f['excede'] ? ' (excede)' : '' }}</td><td class="c">{{ str_replace('.', ',', (string) $f['horas_horario']) }}</td></tr>
    @endforeach
    </tbody>
</table>
<div class="nota"><b>Total:</b> {{ count($filas) }} docente(s), {{ collect($filas)->sum(fn ($f) => count($f['cursos'])) }} curso(s) asignado(s), {{ collect($filas)->sum('horas') }} horas semanales.</div>
</body></html>
