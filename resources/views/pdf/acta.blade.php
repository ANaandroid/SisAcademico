<!doctype html>
<html lang="es"><head><meta charset="utf-8"><title>{{ $acta->codigo }}</title>
<style>
    @page { margin: 30px 34px 46px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #222; }
    h1 { font-size: 14px; margin: 0; text-align: center; } .sub { text-align: center; color: #555; margin-top: 2px; }
    .cab { border-bottom: 2px solid #1565C0; padding-bottom: 6px; margin-bottom: 10px; }
    table { width: 100%; border-collapse: collapse; } .datos td { padding: 2px 4px; }
    .notas th { background: #1565C0; color: #fff; } .notas th, .notas td { border: 1px solid #90A4AE; padding: 4px 5px; }
    .c { text-align: center; } .baja { color: #C62828; } .par td { background: #F5F8FB; }
    .firmas { margin-top: 60px; } .firmas td { width: 50%; text-align: center; vertical-align: top; }
    .linea { border-top: 1px solid #333; width: 220px; margin: 0 auto; padding-top: 3px; }
    .agua { position: fixed; top: 300px; left: 60px; font-size: 80px; color: rgba(198, 40, 40, .12); transform: rotate(-30deg); }
    footer { position: fixed; bottom: -30px; left: 0; right: 0; font-size: 8px; color: #777; }
</style></head><body>
@php
    $a = $acta->asignacion;
    $filas = collect($acta->notas)->sortBy(fn ($f) => $f['apellidos'].' '.$f['nombres'])->values();
    $cuenta = $filas->countBy('condicion');
    $valida = in_array($acta->estado, [\App\Enums\EstadoActa::APROBADA, \App\Enums\EstadoActa::ENVIADA], true);
@endphp
@unless ($valida)<div class="agua">{{ $acta->estado === \App\Enums\EstadoActa::OBSERVADA ? 'OBSERVADA' : 'BORRADOR' }}</div>@endunless
<footer>{{ $institucion }} · {{ $acta->codigo }} · {{ $acta->estado->label() }}{{ $acta->enviada_en ? ' el '.$acta->enviada_en->format('d/m/Y H:i') : '' }} · Generado el {{ now()->format('d/m/Y H:i') }}</footer>
<div class="cab">
    <h1>{{ $institucion }}</h1>
    <h1 style="margin-top: 4px">{{ $acta->tipo->titulo() }}</h1>
    <div class="sub">N.° {{ $acta->codigo }} · Período lectivo {{ $a->periodo->nombre }}</div>
</div>
<table class="datos">
    <tr><td><b>Programa de estudios:</b> {{ $a->curso->programa->nombre }}</td><td><b>Ciclo:</b> {{ $a->curso->ciclo }} · <b>Sección:</b> {{ $a->seccion }}</td></tr>
    <tr><td><b>Unidad didáctica:</b> {{ $a->curso->nombre }}</td><td><b>Créditos:</b> {{ $a->curso->creditos }}</td></tr>
    <tr><td colspan="2"><b>Docente:</b> {{ $a->docente->nombreCompleto() }} (DNI {{ $a->docente->dni }})</td></tr>
    @if ($acta->motivo)<tr><td colspan="2"><b>Motivo de la rectificación:</b> {{ $acta->motivo }}</td></tr>@endif
</table>
<br>
<table class="notas">
    <thead><tr><th class="c" style="width: 26px">N.º</th><th style="width: 70px">DNI</th><th>Apellidos y nombres</th><th class="c" style="width: 46px">Nota</th><th style="width: 90px">En letras</th><th style="width: 92px">Condición</th></tr></thead>
    <tbody>
    @foreach ($filas as $i => $f)
        <tr class="{{ $i % 2 ? 'par' : '' }}">
            <td class="c">{{ $i + 1 }}</td><td>{{ $f['dni'] }}</td><td>{{ $f['apellidos'] }}, {{ $f['nombres'] }}</td>
            <td class="c {{ $f['nota'] < $aprobatoria ? 'baja' : '' }}"><b>{{ str_pad((string) $f['nota'], 2, '0', STR_PAD_LEFT) }}</b></td>
            <td>{{ $letras::de($f['nota']) }}</td>
            <td>{{ \App\Enums\CondicionNota::from($f['condicion'])->label() }}{{ $f['condicion'] === 'dpi' ? ' (inasistencia)' : '' }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
<p><b>Resumen:</b> {{ $filas->count() }} estudiante(s): {{ $cuenta['aprobado'] ?? 0 }} aprobado(s), {{ $cuenta['desaprobado'] ?? 0 }} desaprobado(s), {{ $cuenta['dpi'] ?? 0 }} desaprobado(s) por inasistencia (DPI).
    Escala vigesimal; nota mínima aprobatoria: {{ $aprobatoria }}.</p>
<table class="firmas"><tr>
    <td><div class="linea">{{ $a->docente->nombreCompleto() }}<br>Docente de la unidad didáctica</div><div class="sub">Cerrada el {{ $acta->created_at->format('d/m/Y') }}</div></td>
    <td><div class="linea">{{ $jefe?->name ?? '…………………………' }}<br>V.° B.° Jefe de Unidad Académica</div>
        <div class="sub">{{ $valida && $acta->revisada_en ? 'Aprobada el '.$acta->revisada_en->format('d/m/Y') : 'Pendiente de aprobación' }}</div></td>
</tr></table>
</body></html>
