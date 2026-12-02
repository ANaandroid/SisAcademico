@extends('layouts.panel')
@section('page_title', $asignacion->curso->nombre)
@section('page_heading', 'Registro del curso')
@section('page_actions')
    <a href="{{ auth()->user()->tieneRol('docente') ? route('mis-cursos.index', ['periodo_id' => $asignacion->periodo_id]) : route('asignaciones.index', ['periodo_id' => $asignacion->periodo_id]) }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
@stop
@section('page_content')
@include('mis-cursos._cabecera', ['activa' => 'estudiantes'])
<div class="card shadow-sm"><div class="card-body p-0 table-responsive">
    <table class="table table-striped align-middle mb-0">
        <thead class="table-cabecera"><tr><th class="text-center">N.º</th><th>DNI</th><th>Apellidos y nombres</th><th>Tipo</th></tr></thead>
        <tbody>
        @forelse ($estudiantes as $i => $m)
            <tr><td class="text-center">{{ $i + 1 }}</td><td>{{ $m->estudiante->dni }}</td><td>{{ $m->estudiante->nombreCompleto() }}</td>
                <td>@if ($m->tipo === \App\Enums\TipoMatriculado::REPITENCIA)<span class="badge text-bg-warning">Repitencia</span>@else<span class="text-muted small">Regular</span>@endif</td></tr>
        @empty
            <x-vacio columnas="4" icono="people" texto="Todavía no hay estudiantes matriculados en este curso. Llegan al sincronizar con el Sistema de Matrículas." />
        @endforelse
        </tbody>
    </table>
</div><div class="card-footer bg-body small text-muted">{{ $estudiantes->count() }} estudiante(s) vigentes.</div></div>
@stop
