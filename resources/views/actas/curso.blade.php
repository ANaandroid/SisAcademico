@extends('layouts.panel')
@section('page_title', 'Cierre y actas · '.$asignacion->curso->nombre)
@section('page_heading', 'Registro del curso')
@section('page_content')
@include('mis-cursos._cabecera', ['activa' => 'actas'])

@if ($asignacion->estaAbierta())
    <div class="card shadow-sm mb-3"><div class="card-body">
        <h2 class="h6"><i class="bi bi-lock me-1" aria-hidden="true"></i>Cerrar las notas del curso</h2>
        <p class="small text-muted mb-2">Al cerrar, se genera el acta de evaluación con la nota final de cada estudiante y pasa a la Unidad Académica para su aprobación.
            Después ya no podrá cambiar evaluaciones, notas ni asistencia (si el jefe observa el acta, el curso se vuelve a abrir).</p>
        @if ($problemas)
            <div class="alert alert-warning mb-0"><b>Todavía no se puede cerrar:</b><ul class="mb-0">@foreach ($problemas as $p)<li>{{ $p }}</li>@endforeach</ul></div>
        @elseif ($puedeCerrar)
            <form method="POST" action="{{ route('actas.cerrar', $asignacion) }}" onsubmit="return confirm('¿Cerrar las notas de {{ e($asignacion->curso->nombre) }}? Ya no podrá modificarlas.')">@csrf
                <button class="btn btn-primary" data-cargando="Cerrando…"><i class="bi bi-file-earmark-check"></i> Cerrar notas y generar el acta</button>
                <a href="{{ route('registro.pdf', $asignacion) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary">Revisar antes el registro auxiliar</a>
            </form>
        @else
            <div class="alert alert-success mb-0">Todo listo: el docente ya puede cerrar las notas.</div>
        @endif
    </div></div>
@endif

@includeIf('actas._recuperacion')

<div class="card shadow-sm"><div class="card-header bg-body"><h2 class="h6 mb-0">Actas del curso</h2></div>
    <div class="card-body p-0">@include('actas._tabla', ['actas' => $asignacion->actas])</div></div>
@stop
