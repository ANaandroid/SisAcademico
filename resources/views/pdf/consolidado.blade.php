<!doctype html>
<html lang="es"><head><meta charset="utf-8"><title>Consolidado de notas</title>@include('pdf._reporte_estilos')</head><body>
@php $aprob = (int) $reglas['nota_aprobatoria']; $pad = fn ($n) => $n === null ? '—' : str_pad((string) $n, 2, '0', STR_PAD_LEFT); @endphp
<footer>{{ $institucion }} · Consolidado de notas generado el {{ $generado->format('d/m/Y H:i') }}</footer>
<div class="cab">
    <h1>{{ $institucion }} · CONSOLIDADO DE NOTAS</h1>
    <div class="muted">Período lectivo {{ $periodo->nombre }} · {{ $programa->nombre }} · Ciclo {{ $ciclo }}</div>
</div>
<table class="grilla">
    <thead><tr><th class="c">N.º</th><th>DNI</th><th>Apellidos y nombres</th>
        @foreach ($cursos as $i => $c)<th class="c">C{{ $i + 1 }}{{ ($oficiales[$c->id] ?? false) ? '' : '*' }}</th>@endforeach
        <th class="c">Prom.</th><th class="c">Desap.</th></tr></thead>
    <tbody>
    @forelse ($filas as $n => $f)
        <tr class="{{ $n % 2 ? 'par' : '' }}"><td class="c">{{ $n + 1 }}</td><td>{{ $f['dni'] }}</td><td>{{ $f['estudiante'] }}</td>
            @foreach ($cursos as $c)
                @if (! array_key_exists($c->id, $f['notas']))<td class="c muted">NM</td>
                @else @php $v = $f['notas'][$c->id]; @endphp<td class="c {{ $v !== null && $v < $aprob ? 'baja' : '' }}">{{ $pad($v) }}</td>@endif
            @endforeach
            <td class="c b">{{ $f['promedio'] === null ? '—' : number_format($f['promedio'], 2, ',', '') }}</td><td class="c {{ $f['desaprobados'] ? 'baja' : '' }}">{{ $f['desaprobados'] }}</td></tr>
    @empty
        <tr><td colspan="{{ 5 + $cursos->count() }}" class="c">No hay estudiantes matriculados.</td></tr>
    @endforelse
    </tbody>
</table>
<div class="nota"><b>Cursos:</b> @foreach ($cursos as $i => $c) C{{ $i + 1 }} = {{ $c->nombre }}{{ $loop->last ? '.' : ';' }} @endforeach
    <br>* Nota provisional: el acta del curso aún no está aprobada. NM = no matriculado en el curso. Aprobado desde {{ $aprob }}.
    @if ($filas !== []) <br><b>Resumen:</b> {{ $resumen['estudiantes'] }} estudiante(s), {{ $resumen['con_desaprobados'] }} con algún curso desaprobado.@endif</div>
</body></html>
