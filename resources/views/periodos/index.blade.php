@extends('layouts.panel')
@section('page_title', 'Períodos')
@section('page_heading', 'Períodos lectivos')
@section('page_actions')<a href="{{ route('periodos.create') }}" class="btn btn-outline-primary"><i class="bi bi-plus-lg"></i> Nuevo período local</a>@stop
@section('page_content')
<x-aviso-replica />
<div class="card shadow-sm"><div class="card-body p-0 table-responsive">
    <table class="table table-striped align-middle mb-0">
        <thead class="table-cabecera"><tr><th>Período</th><th>Inicio</th><th>Fin</th><th>Estado</th><th class="text-center">Matriculados</th><th>Origen</th><th class="text-end">Acciones</th></tr></thead>
        <tbody>
        @forelse ($periodos as $p)
            <tr>
                <td class="fw-semibold">{{ $p->nombre }}</td><td>{{ $p->fecha_inicio->format('d/m/Y') }}</td><td>{{ $p->fecha_fin->format('d/m/Y') }}</td>
                <td><span class="badge text-bg-{{ ['activo' => 'success', 'inactivo' => 'secondary', 'cerrado' => 'dark'][$p->estado->value] }}">{{ $p->estado->label() }}</span></td>
                <td class="text-center"><a href="{{ route('matriculados.index', ['periodo_id' => $p->id]) }}">{{ $p->matriculados_count }}</a></td>
                <td><x-origen :modelo="$p" /></td>
                <td class="text-end text-nowrap"><x-acciones-local :modelo="$p" :editar="route('periodos.edit', $p)" :eliminar="route('periodos.destroy', $p)" :nombre="'el período '.$p->nombre" /></td>
            </tr>
        @empty
            <x-vacio columnas="7" icono="calendar3" texto="No hay períodos. Sincronice con el Sistema de Matrículas." />
        @endforelse
        </tbody>
    </table>
</div><div class="card-footer bg-body">{{ $periodos->links() }}</div></div>
@stop
