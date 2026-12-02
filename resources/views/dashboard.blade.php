@extends('layouts.panel')
@section('page_title', 'Inicio')
@section('page_heading', 'Bienvenido, '.auth()->user()->name)

@section('page_content')
    @isset($indicadores)
        <div class="row g-3 mb-3">
            @foreach ($indicadores as $i)
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm h-100 card-elevable"><div class="card-body d-flex align-items-center gap-3">
                        <i class="bi bi-{{ $i['icono'] }} fs-2 text-primary" aria-hidden="true"></i>
                        <div>
                            <div class="text-muted small">{{ $i['texto'] }}</div>
                            <div class="fs-3 fw-semibold">{{ $i['valor'] }}</div>
                            @if ($i['ruta'])<a href="{{ $i['ruta'] }}" class="small stretched-link">Ver detalle</a>@endif
                        </div>
                    </div></div>
                </div>
            @endforeach
        </div>
        <div class="alert alert-info border-0 shadow-sm">
            <i class="bi bi-info-circle me-1"></i>
            Pasos del período: registrar a los docentes → importar cursos y matriculados del Sistema de Matrículas →
            asignar cursos y horarios → los docentes suben sílabo, asistencia y notas → aprobar y enviar las actas.
        </div>
    @else
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h2 class="h5"><i class="bi bi-person-video3 me-1"></i> {{ $docente?->nombreCompleto() ?? auth()->user()->name }}</h2>
                <p class="text-muted mb-1">DNI {{ $docente?->dni ?? '—' }} · {{ $docente?->condicion?->label() }} @if ($docente?->especialidad) · {{ $docente->especialidad }} @endif</p>
                <p class="mb-0">Aquí verá los cursos que la Unidad Académica le asigne en el período, con su horario, sílabo, asistencia y notas.</p>
            </div>
        </div>
    @endisset
@stop
