@extends('layouts.panel')
@section('page_title', 'Estudiantes')
@section('page_heading', 'Estudiantes')
@section('page_actions')<a href="{{ route('estudiantes.create') }}" class="btn btn-outline-primary"><i class="bi bi-person-plus"></i> Nuevo estudiante local</a>@stop
@section('page_content')
<x-aviso-replica />
<div class="card shadow-sm">
    <div class="card-header bg-body">
        <form method="GET" class="row g-2">
            <div class="col-md-5"><label for="buscar" class="visually-hidden">Buscar</label><input type="search" id="buscar" name="buscar" value="{{ $buscar }}" class="form-control" placeholder="Buscar por DNI, nombres o apellidos" maxlength="100"></div>
            <div class="col-md-4"><label for="programa_id" class="visually-hidden">Programa</label>
                <select id="programa_id" name="programa_id" class="form-select"><option value="">Todos los programas</option>
                    @foreach ($programas as $id => $nombre)<option value="{{ $id }}" @selected($programaId === $id)>{{ $nombre }}</option>@endforeach
                </select></div>
            <div class="col-md-3 d-flex gap-2"><button class="btn btn-primary"><i class="bi bi-search"></i> Buscar</button><a href="{{ route('estudiantes.index') }}" class="btn btn-outline-secondary">Limpiar</a></div>
        </form>
    </div>
    <div class="card-body p-0 table-responsive">
        <table class="table table-striped table-hover align-middle mb-0">
            <thead class="table-cabecera"><tr><th>DNI</th><th>Apellidos y nombres</th><th>Programa</th><th class="text-center">Ciclo</th><th>Estado</th><th>Origen</th><th class="text-end">Ver</th></tr></thead>
            <tbody>
            @forelse ($estudiantes as $e)
                <tr>
                    <td>{{ $e->dni }}</td><td class="fw-semibold">{{ $e->nombreCompleto() }}</td><td class="small">{{ $e->programa->nombre }}</td>
                    <td class="text-center">{{ $e->ciclo_actual }}</td><td>{{ $e->estado->label() }}</td><td><x-origen :modelo="$e" /></td>
                    <td class="text-end"><a href="{{ route('estudiantes.show', $e) }}" class="btn btn-sm btn-outline-primary" aria-label="Ver a {{ $e->nombreCompleto() }}"><i class="bi bi-eye"></i></a></td>
                </tr>
            @empty
                <x-vacio columnas="7" icono="person-badge" texto="No se encontraron estudiantes." />
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-body">{{ $estudiantes->links() }}</div>
</div>
@stop
