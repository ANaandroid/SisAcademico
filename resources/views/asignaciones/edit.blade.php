@extends('layouts.panel')
@section('page_title', 'Cambiar asignación')
@section('page_heading', 'Cambiar docente o sección')
@section('page_content')
<form method="POST" action="{{ route('asignaciones.update', $asignacion) }}" class="card shadow-sm" style="max-width: 46rem" novalidate>
    @csrf @method('PUT')
    <div class="card-body row g-3">
        <div class="col-12">
            <div class="text-muted small">{{ $asignacion->periodo->nombre }} · {{ $asignacion->curso->programa->nombre }} · ciclo {{ $asignacion->curso->ciclo }}</div>
            <div class="fs-5 fw-semibold">{{ $asignacion->curso->nombre }} <span class="text-muted small">({{ $asignacion->curso->horas }} h)</span></div>
        </div>
        @include('asignaciones._docente', ['actual' => $asignacion])
    </div>
    <div class="card-footer bg-body d-flex gap-2">
        <button class="btn btn-primary" data-cargando="Guardando…"><i class="bi bi-save"></i> Guardar</button>
        <a href="{{ route('asignaciones.index', ['periodo_id' => $asignacion->periodo_id]) }}" class="btn btn-outline-secondary">Cancelar</a>
    </div>
</form>
@stop
