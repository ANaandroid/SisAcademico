@extends('layouts.panel')
@section('page_title', 'Programas')
@section('page_heading', 'Programas de estudio')
@section('page_actions')<a href="{{ route('programas.create') }}" class="btn btn-outline-primary"><i class="bi bi-plus-lg"></i> Nuevo programa local</a>@stop
@section('page_content')
<x-aviso-replica />
<div class="card shadow-sm"><div class="card-body p-0 table-responsive">
    <table class="table table-striped align-middle mb-0">
        <thead class="table-cabecera"><tr><th>Programa</th><th class="text-center">Ciclos</th><th class="text-center">Cursos</th><th class="text-center">Estudiantes</th><th>Estado</th><th>Origen</th><th class="text-end">Acciones</th></tr></thead>
        <tbody>
        @forelse ($programas as $p)
            <tr>
                <td class="fw-semibold">{{ $p->nombre }}</td><td class="text-center">{{ $p->duracion_ciclos }}</td>
                <td class="text-center"><a href="{{ route('cursos.index', ['programa_id' => $p->id]) }}">{{ $p->cursos_count }}</a></td>
                <td class="text-center"><a href="{{ route('estudiantes.index', ['programa_id' => $p->id]) }}">{{ $p->estudiantes_count }}</a></td>
                <td><span class="badge text-bg-{{ $p->activo ? 'success' : 'secondary' }}">{{ $p->activo ? 'Activo' : 'Inactivo' }}</span></td>
                <td><x-origen :modelo="$p" /></td>
                <td class="text-end text-nowrap"><x-acciones-local :modelo="$p" :editar="route('programas.edit', $p)" :eliminar="route('programas.destroy', $p)" :nombre="'el programa '.$p->nombre" /></td>
            </tr>
        @empty
            <x-vacio columnas="7" icono="mortarboard" texto="No hay programas. Sincronice con el Sistema de Matrículas." />
        @endforelse
        </tbody>
    </table>
</div><div class="card-footer bg-body">{{ $programas->links() }}</div></div>
@stop
