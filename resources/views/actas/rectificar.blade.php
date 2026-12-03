@extends('layouts.panel')
@section('page_title', 'Acta rectificatoria')
@section('page_heading', 'Acta rectificatoria')
@section('page_actions')<a href="{{ route('actas.index', ['periodo_id' => $asignacion->periodo_id]) }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Actas</a>@stop
@section('page_content')
<div class="card shadow-sm mb-3"><div class="card-body">
    <div class="text-muted small">{{ $asignacion->periodo->nombre }} · {{ $asignacion->curso->programa->nombre }} · ciclo {{ $asignacion->curso->ciclo }}</div>
    <div class="fs-5 fw-semibold">{{ $asignacion->curso->nombre }} · sección {{ $asignacion->seccion }}</div>
    <div class="small">{{ $asignacion->docente->nombreCompleto() }}</div>
</div></div>
<div class="alert alert-light border small"><i class="bi bi-info-circle me-1" aria-hidden="true"></i>
    Escriba la <b>nota corregida</b> solo de los estudiantes que cambian; deje vacío el resto. El acta rectificatoria lleva solo esas notas, queda aprobada con su firma y se envía al Sistema de Matrículas, donde reemplaza a la nota anterior. Queda registrada en la auditoría y se avisa al docente.</div>
<form method="POST" action="{{ route('actas.rectificar.guardar', $asignacion) }}" class="card shadow-sm" novalidate>
    @csrf
    <div class="card-body p-0 table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead class="table-cabecera"><tr><th>Estudiante</th><th class="text-center">Nota vigente</th><th>Según acta</th><th class="text-center" style="width: 11rem">Nota corregida</th></tr></thead>
            <tbody>
            @foreach ($vigentes as $id => $f)
                <tr>
                    <td>{{ $f['apellidos'] }}, {{ $f['nombres'] }} <span class="text-muted small">· {{ $f['dni'] }}</span></td>
                    <td class="text-center fw-semibold">{{ str_pad((string) $f['nota'], 2, '0', STR_PAD_LEFT) }}</td>
                    <td class="small text-muted">{{ $f['acta'] }}</td>
                    <td class="text-center"><input type="number" name="notas[{{ $id }}]" value="{{ old("notas.$id") }}" min="0" max="20" step="1" inputmode="numeric" aria-label="Nota corregida de {{ $f['apellidos'] }}, {{ $f['nombres'] }}"
                        @class(['form-control form-control-sm text-center mx-auto', 'is-invalid' => $errors->has("notas.$id")]) style="max-width: 5rem"></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-body border-top">
        <label for="motivo" class="form-label">Motivo de la rectificación</label>
        <textarea id="motivo" name="motivo" rows="2" maxlength="255" required class="form-control @error('motivo') is-invalid @enderror" placeholder="p. ej. Error de transcripción en la evaluación final, según informe del docente N.° …">{{ old('motivo') }}</textarea>
        @error('motivo')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="card-footer bg-body"><button class="btn btn-primary" data-cargando="Emitiendo…" onclick="return confirm('¿Emitir el acta rectificatoria y enviarla?')"><i class="bi bi-pencil-square"></i> Emitir acta rectificatoria</button></div>
</form>
@stop
