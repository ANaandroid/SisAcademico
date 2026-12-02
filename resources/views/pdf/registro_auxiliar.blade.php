<!doctype html>
<html lang="es"><head><meta charset="utf-8"><title>Registro auxiliar</title>
<style>
    @page { margin: 22px 26px 40px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #222; }
    h1 { font-size: 13px; margin: 0; } .muted { color: #666; }
    .cab { border-bottom: 2px solid #1565C0; padding-bottom: 5px; margin-bottom: 8px; }
    table { width: 100%; border-collapse: collapse; }
    .datos td { border: none; padding: 1px 4px; font-size: 9.5px; }
    .grilla th { background: #1565C0; color: #fff; font-weight: bold; } .grilla th, .grilla td { border: 1px solid #90A4AE; padding: 3px 4px; }
    .grilla th.sub { background: #E3F2FD; color: #0D47A1; font-weight: normal; }
    .c { text-align: center; } .baja { color: #C62828; font-weight: bold; } .final { font-weight: bold; font-size: 10px; }
    .par td { background: #F5F8FB; }
    .pie { margin-top: 10px; } .pie td { border: none; vertical-align: top; padding: 2px 4px; }
    .firma { margin-top: 38px; border-top: 1px solid #333; width: 220px; text-align: center; padding-top: 3px; }
    footer { position: fixed; bottom: -26px; left: 0; right: 0; font-size: 8px; color: #777; }
</style></head><body>
@php $pad = fn ($n) => $n === null ? '—' : str_pad((string) $n, 2, '0', STR_PAD_LEFT); $aprob = (int) $reglas['nota_aprobatoria']; @endphp
<footer>{{ $institucion }} · Registro auxiliar generado el {{ $generado->format('d/m/Y H:i') }} · Documento de trabajo del docente: las notas oficiales constan en el acta.</footer>
<div class="cab">
    <h1>{{ $institucion }} · REGISTRO AUXILIAR DE EVALUACIÓN Y ASISTENCIA</h1>
    <div class="muted">Período lectivo {{ $asignacion->periodo->nombre }} · Estado: {{ $asignacion->estado->label() }}</div>
</div>
<table class="datos">
    <tr><td><b>Programa de estudios:</b> {{ $asignacion->curso->programa->nombre }}</td><td><b>Ciclo:</b> {{ $asignacion->curso->ciclo }} · <b>Sección:</b> {{ $asignacion->seccion }}</td></tr>
    <tr><td><b>Unidad didáctica:</b> {{ $asignacion->curso->nombre }}</td><td><b>Créditos:</b> {{ $asignacion->curso->creditos }} · <b>Horas semanales:</b> {{ $asignacion->curso->horas }}</td></tr>
    <tr><td><b>Docente:</b> {{ $asignacion->docente->nombreCompleto() }} (DNI {{ $asignacion->docente->dni }})</td><td><b>Sesiones registradas:</b> {{ $sesiones }}</td></tr>
</table>
<br>
<table class="grilla">
    <thead>
        <tr>
            <th class="c" rowspan="2">N.º</th><th rowspan="2">DNI</th><th rowspan="2">Apellidos y nombres</th>
            <th class="c" colspan="{{ max(1, $asignacion->evaluaciones->count()) }}">Evaluaciones (peso)</th>
            <th class="c" colspan="4">Asistencia</th>
            <th class="c" rowspan="2">Promedio</th><th class="c" rowspan="2">Nota final</th><th class="c" rowspan="2">Condición</th>
        </tr>
        <tr>
            @forelse ($asignacion->evaluaciones as $i => $e)<th class="c sub" title="{{ $e->nombre }}">E{{ $i + 1 }} ({{ $e->peso }}%)</th>@empty<th class="c sub">—</th>@endforelse
            <th class="c sub">A</th><th class="c sub">F</th><th class="c sub">J</th><th class="c sub">% Inas.</th>
        </tr>
    </thead>
    <tbody>
    @forelse ($estudiantes as $n => $m)
        @php $r = $resultados[$m->id]; $a = $asistencia[$m->id]; @endphp
        <tr class="{{ $n % 2 ? 'par' : '' }}">
            <td class="c">{{ $n + 1 }}</td><td>{{ $m->estudiante->dni }}</td><td>{{ $m->estudiante->nombreCompleto() }}{{ $m->tipo->value === 'repitencia' ? ' (R)' : '' }}</td>
            @forelse ($asignacion->evaluaciones as $e)
                @php $v = $grilla[$m->id][$e->id] ?? null; @endphp
                <td class="c {{ $v !== null && $v < $aprob ? 'baja' : '' }}">{{ $pad($v) }}</td>
            @empty<td class="c">—</td>@endforelse
            <td class="c">{{ $a['presente'] + $a['tardanza'] }}</td><td class="c">{{ $a['falta'] }}</td><td class="c">{{ $a['justificada'] }}</td>
            <td class="c {{ $r->condicion->value === 'dpi' ? 'baja' : '' }}">{{ str_replace('.', ',', $a['porcentaje']) }}</td>
            <td class="c">{{ $r->promedio === null ? '—' : number_format($r->promedio, 2, ',', '') }}</td>
            <td class="c final {{ $r->notaFinal !== null && $r->notaFinal < $aprob ? 'baja' : '' }}">{{ $pad($r->notaFinal) }}</td>
            <td class="c">{{ $r->condicion->label() }}{{ $r->puedeRecuperar ? ' (rec.)' : '' }}</td>
        </tr>
    @empty
        <tr><td colspan="12" class="c">El curso no tiene estudiantes.</td></tr>
    @endforelse
    </tbody>
</table>
<table class="pie">
    <tr>
        <td style="width: 58%">
            <b>Evaluaciones:</b>
            @foreach ($asignacion->evaluaciones as $i => $e) E{{ $i + 1 }} = {{ $e->nombre }} ({{ $e->peso }} %){{ $loop->last ? '.' : ';' }} @endforeach
            <br><b>Leyenda:</b> A = asistencias (incluye tardanzas), F = faltas, J = faltas justificadas, (R) = repitencia, (rec.) = puede rendir recuperación.
            <br><b>Reglas:</b> escala 0–20, aprobado desde {{ $aprob }}; la fracción ≥ 0,5 sube; más del {{ $reglas['inasistencia_maxima'] }} % de inasistencias = DPI (nota 00);
            recuperación con nota final de {{ $reglas['recuperacion_desde'] }} a {{ $reglas['recuperacion_hasta'] }}.
            <br><b>Resumen:</b> {{ $conteo['aprobado'] }} aprobado(s), {{ $conteo['desaprobado'] }} desaprobado(s), {{ $conteo['dpi'] }} DPI, {{ $conteo['pendiente'] }} pendiente(s).
        </td>
        <td style="text-align: right"><div class="firma" style="margin-left: auto">{{ $asignacion->docente->nombreCompleto() }}<br>Docente</div></td>
    </tr>
</table>
</body></html>
