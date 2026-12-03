@extends('layouts.panel')
@section('page_title', 'Reportes')
@section('page_heading', 'Reportes')
@section('page_content')
@php
    $reportes = [
        ['reportes.notas', 'table', 'Consolidado de notas', 'Notas finales de cada estudiante por programa y ciclo, con promedio y cursos desaprobados. Usa la nota del acta cuando ya está aprobada.'],
        ['reportes.carga', 'person-workspace', 'Carga docente', 'Cursos, secciones y horas semanales de cada docente, comparadas con el máximo permitido y con el horario.'],
        ['reportes.asistencia', 'calendar-check', 'Asistencia por curso', 'Sesiones registradas, asistencia promedio, estudiantes en riesgo y DPI por curso. El CSV trae el detalle por estudiante.'],
    ];
@endphp
<div class="row g-3">
    @foreach ($reportes as [$ruta, $icono, $titulo, $texto])
        <div class="col-md-4">
            <a href="{{ route($ruta) }}" class="card shadow-sm h-100 card-elevable text-decoration-none text-body"><div class="card-body">
                <div class="fs-3 text-primary mb-2"><i class="bi bi-{{ $icono }}" aria-hidden="true"></i></div>
                <h2 class="h5">{{ $titulo }}</h2>
                <p class="small text-muted mb-2">{{ $texto }}</p>
                <span class="small"><i class="bi bi-display" aria-hidden="true"></i> Pantalla · <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> PDF · <i class="bi bi-filetype-csv" aria-hidden="true"></i> Excel (CSV)</span>
            </div></a>
        </div>
    @endforeach
</div>
@stop
