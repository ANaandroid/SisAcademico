@extends('layouts.panel')
@section('page_title', 'Carga docente')
@section('page_heading', 'Carga docente')
@section('page_actions')@if ($periodo)@include('reportes._descargas')@endif @stop
@section('page_content')
<div class="card shadow-sm">
    <div class="card-header bg-body">
        <form method="GET" class="row g-2">
            @include('reportes._periodo')
            <div class="col-md-4 d-flex gap-2"><button class="btn btn-primary"><i class="bi bi-funnel"></i> Ver</button><a href="{{ route('reportes.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Reportes</a></div>
        </form>
    </div>
    <div class="card-body small text-muted py-2">Máximo permitido: {{ $maxima }} horas semanales por docente (RA-07). «En horario» son las horas programadas en el horario semanal.</div>
    @if ($filas === [])
        <div class="card-body"><p class="text-muted text-center mb-0"><i class="bi bi-person-workspace me-1" aria-hidden="true"></i>No hay docentes activos.</p></div>
    @else
    <div class="card-body p-0 table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead class="table-cabecera"><tr><th>Docente</th><th>Cursos</th><th class="text-center">Estudiantes</th><th class="text-center">Horas/sem.</th><th class="text-center">En horario</th></tr></thead>
            <tbody>
            @foreach ($filas as $f)
                <tr>
                    <td><div class="fw-semibold">{{ $f['docente']->nombreCompleto() }}</div><div class="small text-muted">{{ $f['docente']->condicion?->label() }} · {{ $f['docente']->especialidad }}</div></td>
                    <td class="small">
                        @forelse ($f['cursos'] as $c)<div>{{ $c['nombre'] }} ({{ $c['seccion'] }}) <span class="text-muted">· ciclo {{ $c['ciclo'] }} · {{ $c['horas'] }} h</span></div>
                        @empty<span class="text-muted">Sin cursos en el período</span>@endforelse
                    </td>
                    <td class="text-center">{{ $f['estudiantes'] }}</td>
                    <td class="text-center"><span @class(['fw-semibold', 'text-danger' => $f['excede']])>{{ $f['horas'] }}</span>@if ($f['excede']) <i class="bi bi-exclamation-triangle text-danger" title="Excede el máximo"></i>@endif
                        <div class="progress mt-1" style="height: 4px" role="presentation"><div @class(['progress-bar', 'bg-danger' => $f['excede']]) style="width: {{ min(100, $maxima ? $f['horas'] * 100 / $maxima : 0) }}%"></div></div></td>
                    <td @class(['text-center', 'text-warning-emphasis' => $f['horas_horario'] < $f['horas']])>{{ str_replace('.', ',', (string) $f['horas_horario']) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    @endif
</div>
@stop
