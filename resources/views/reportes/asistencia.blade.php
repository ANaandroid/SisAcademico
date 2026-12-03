@extends('layouts.panel')
@section('page_title', 'Asistencia por curso')
@section('page_heading', 'Asistencia por curso')
@section('page_actions')@if ($periodo)@include('reportes._descargas')@endif @stop
@section('page_content')
<div class="card shadow-sm">
    <div class="card-header bg-body">
        <form method="GET" class="row g-2">
            @include('reportes._periodo')
            <div class="col-md-5"><label for="programa_id" class="visually-hidden">Programa</label>
                <select id="programa_id" name="programa_id" class="form-select"><option value="">Todos los programas</option>
                    @foreach ($programas as $id => $nombre)<option value="{{ $id }}" @selected($programaId === $id)>{{ $nombre }}</option>@endforeach
                </select></div>
            <div class="col-md-3 d-flex gap-2"><button class="btn btn-primary"><i class="bi bi-funnel"></i> Ver</button><a href="{{ route('reportes.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Reportes</a></div>
        </form>
    </div>
    <div class="card-body small text-muted py-2">«En riesgo»: tienen dos tercios o más del límite de inasistencias ({{ $maxima }} %) sin llegar a DPI. El detalle por estudiante está en el CSV y en el registro auxiliar de cada curso.</div>
    @if ($filas === [])
        <div class="card-body"><p class="text-muted text-center mb-0"><i class="bi bi-calendar-check me-1" aria-hidden="true"></i>No hay cursos asignados en este período.</p></div>
    @else
    <div class="card-body p-0 table-responsive">
        <table class="table table-sm table-striped align-middle mb-0">
            <thead class="table-cabecera"><tr><th>Curso</th><th>Docente</th><th class="text-center">Sesiones</th><th class="text-center">Estudiantes</th><th class="text-center">Asistencia</th><th class="text-center">En riesgo</th><th class="text-center">DPI</th><th class="text-end">Registro</th></tr></thead>
            <tbody>
            @foreach ($filas as $f)
                @php $a = $f['asignacion']; @endphp
                <tr>
                    <td>{{ $a->curso->nombre }} ({{ $a->seccion }})<div class="small text-muted">{{ $a->curso->programa->nombre }} · ciclo {{ $a->curso->ciclo }}</div></td>
                    <td class="small">{{ $a->docente->nombreCompleto() }}</td>
                    <td @class(['text-center', 'text-warning-emphasis' => ! $f['sesiones']])>{{ $f['sesiones'] }}</td>
                    <td class="text-center">{{ $f['estudiantes'] }}</td>
                    <td class="text-center">{{ $f['asistencia'] === null ? '—' : str_replace('.', ',', (string) $f['asistencia']).' %' }}</td>
                    <td @class(['text-center', 'text-warning-emphasis fw-semibold' => $f['riesgo']])>{{ $f['riesgo'] }}</td>
                    <td @class(['text-center', 'text-danger fw-semibold' => $f['dpi']])>{{ $f['dpi'] }}</td>
                    <td class="text-end"><a href="{{ route('registro.pdf', $a) }}" target="_blank" class="btn btn-sm btn-outline-danger" title="Registro auxiliar (PDF)" aria-label="Registro auxiliar de {{ $a->curso->nombre }}"><i class="bi bi-file-earmark-pdf"></i></a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    @endif
</div>
@stop
