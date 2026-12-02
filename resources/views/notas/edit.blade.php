@extends('layouts.panel')
@section('page_title', 'Notas · '.$asignacion->curso->nombre)
@section('page_heading', 'Registro del curso')
@section('page_content')
@include('mis-cursos._cabecera', ['activa' => 'notas'])

@if ($asignacion->evaluaciones->isEmpty())
    <div class="alert alert-warning">Primero registre las evaluaciones del curso en la pestaña
        <a href="{{ route('evaluaciones.index', $asignacion) }}">Evaluaciones</a>.</div>
@elseif ($estudiantes->isEmpty())
    <div class="alert alert-light border">El curso todavía no tiene estudiantes.</div>
@else
<form method="POST" action="{{ route('notas.update', $asignacion) }}" id="form-notas" class="card shadow-sm" novalidate>
    @csrf @method('PUT')
    <div class="card-body p-0 table-responsive">
        <table class="table table-sm table-bordered align-middle mb-0 tabla-notas">
            <thead class="table-cabecera">
                <tr>
                    <th class="text-center" style="width: 3rem">N.º</th><th>Apellidos y nombres</th>
                    @foreach ($asignacion->evaluaciones as $e)
                        <th class="text-center col-nota" title="{{ $e->nombre }}"><div class="small text-truncate">{{ $e->nombre }}</div><div class="fw-normal small">{{ $e->peso }} %</div></th>
                    @endforeach
                    <th class="text-center col-nota">Promedio</th><th class="text-center col-nota">Nota final</th><th class="text-center">Condición</th>
                </tr>
            </thead>
            <tbody>
            @foreach ($estudiantes as $i => $m)
                <tr>
                    <td class="text-center">{{ $i + 1 }}</td>
                    <td class="text-nowrap">{{ $m->estudiante->nombreCompleto() }}@if ($m->tipo === \App\Enums\TipoMatriculado::REPITENCIA) <span class="badge text-bg-warning">R</span>@endif</td>
                    @foreach ($asignacion->evaluaciones as $e)
                        @php $valor = old("notas.{$m->id}.{$e->id}", $grilla[$m->id][$e->id] ?? ''); @endphp
                        <td class="text-center p-1">
                            @if ($editable)
                                <input type="number" name="notas[{{ $m->id }}][{{ $e->id }}]" value="{{ $valor }}" min="0" max="20" step="1" inputmode="numeric"
                                    aria-label="{{ $e->nombre }} de {{ $m->estudiante->nombreCompleto() }}"
                                    @class(['form-control form-control-sm text-center input-nota', 'is-invalid' => $errors->has("notas.{$m->id}.{$e->id}"), 'nota-baja' => $valor !== '' && (int) $valor < $aprobatoria])>
                            @else
                                <span @class(['nota-baja-texto' => $valor !== '' && (int) $valor < $aprobatoria])>{{ $valor === '' ? '—' : str_pad((string) $valor, 2, '0', STR_PAD_LEFT) }}</span>
                            @endif
                        </td>
                    @endforeach
                    @php $r = $calculo[$m->id]; @endphp
                    <td class="text-center">{{ $r->promedio === null ? '—' : number_format($r->promedio, 2, ',', '') }}</td>
                    <td @class(['text-center fw-bold', 'nota-baja-texto' => $r->notaFinal !== null && $r->notaFinal < $aprobatoria])>{{ $r->notaFinal === null ? '—' : str_pad((string) $r->notaFinal, 2, '0', STR_PAD_LEFT) }}</td>
                    <td class="text-center text-nowrap"><x-badge :estado="$r->condicion" />
                        @if ($r->condicion === \App\Enums\CondicionNota::PENDIENTE && $r->notasFaltantes)<div class="small text-muted">faltan {{ $r->notasFaltantes }}</div>@endif
                        @if ($r->puedeRecuperar)<div class="small text-warning-emphasis">puede recuperar</div>@endif</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-body d-flex flex-wrap gap-2 align-items-center">
        @if ($editable)
            <button class="btn btn-primary" data-cargando="Guardando…"><i class="bi bi-save"></i> Guardar notas</button>
            <span class="small text-muted" id="aviso-cambios" hidden><i class="bi bi-exclamation-circle text-warning" aria-hidden="true"></i> Hay cambios sin guardar.</span>
        @endif
        <span class="small text-muted ms-auto">Promedio y condición se actualizan al guardar · Escala 0–20 · aprobado desde {{ $aprobatoria }} · deje vacío lo que aún no califica. <span class="text-danger">En rojo</span>: menor de {{ $aprobatoria }}.</span>
    </div>
</form>
@if ($editable)
<script>
    (() => {
        const form = document.getElementById('form-notas'), aviso = document.getElementById('aviso-cambios');
        let cambios = false;
        form.addEventListener('input', (ev) => {
            const v = ev.target.value;
            ev.target.classList.toggle('nota-baja', v !== '' && Number(v) < {{ $aprobatoria }});
            ev.target.classList.toggle('is-invalid', v !== '' && (!Number.isInteger(Number(v)) || v < 0 || v > 20));
            cambios = true; aviso.hidden = false;
        });
        // Enter baja a la fila siguiente (como en una hoja de cálculo) en vez de enviar.
        form.addEventListener('keydown', (ev) => {
            if (ev.key !== 'Enter' || !ev.target.classList.contains('input-nota')) return;
            ev.preventDefault();
            const celda = ev.target.closest('td'), col = [...celda.parentNode.children].indexOf(celda);
            const abajo = celda.parentNode.nextElementSibling?.children[col]?.querySelector('input');
            (abajo ?? ev.target).focus(); abajo?.select();
        });
        form.addEventListener('submit', () => { cambios = false; });
        window.addEventListener('beforeunload', (ev) => { if (cambios) { ev.preventDefault(); ev.returnValue = ''; } });
    })();
</script>
@endif
@endif
@stop
