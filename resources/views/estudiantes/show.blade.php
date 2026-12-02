@extends('layouts.panel')
@section('page_title', 'Estudiante')
@section('page_heading', $estudiante->nombreCompleto())
@section('page_actions')
    <div class="d-flex gap-2"><x-acciones-local :modelo="$estudiante" :editar="route('estudiantes.edit', $estudiante)" :eliminar="route('estudiantes.destroy', $estudiante)" :nombre="'a '.$estudiante->nombreCompleto()" /></div>
@stop
@section('page_content')
<div class="card shadow-sm mb-3"><div class="card-body row g-2">
    <div class="col-md-2"><div class="text-muted small">DNI</div>{{ $estudiante->dni }}</div>
    <div class="col-md-5"><div class="text-muted small">Programa</div>{{ $estudiante->programa->nombre }}</div>
    <div class="col-md-1"><div class="text-muted small">Ciclo</div>{{ $estudiante->ciclo_actual }}</div>
    <div class="col-md-2"><div class="text-muted small">Estado</div>{{ $estudiante->estado->label() }}</div>
    <div class="col-md-2"><div class="text-muted small">Origen</div><x-origen :modelo="$estudiante" /></div>
</div></div>
<div class="card shadow-sm">
    <div class="card-header bg-body"><h2 class="h6 mb-0">Cursos por período</h2></div>
    <div class="card-body p-0 table-responsive">
        <table class="table table-striped align-middle mb-0">
            <thead class="table-cabecera"><tr><th>Período</th><th>Curso</th><th class="text-center">Ciclo</th><th>Tipo</th><th>Situación</th></tr></thead>
            <tbody>
            @forelse ($estudiante->matriculados as $m)
                <tr><td>{{ $m->periodo->nombre }}</td><td>{{ $m->curso->nombre }}</td><td class="text-center">{{ $m->ciclo_matricula }}</td><td>{{ $m->tipo->label() }}</td>
                    <td>@if ($m->vigente)<span class="badge text-bg-success">Vigente</span>@else<span class="badge text-bg-warning" title="Ya no figura en el Sistema de Matrículas">No vigente</span>@endif</td></tr>
            @empty
                <x-vacio columnas="5" icono="journal-x" texto="Sin cursos registrados." />
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@stop
