@extends('layouts.panel')
@section('page_title', 'Docentes')
@section('page_heading', 'Docentes')
@section('page_actions')<a href="{{ route('docentes.create') }}" class="btn btn-primary"><i class="bi bi-person-plus"></i> Nuevo docente</a>@stop

@section('page_content')
<div class="card shadow-sm">
    <div class="card-header bg-body">
        <form method="GET" class="row g-2">
            <div class="col-md-6"><label for="buscar" class="visually-hidden">Buscar por DNI o nombre</label>
                <input type="search" id="buscar" name="buscar" value="{{ $buscar }}" class="form-control" placeholder="Buscar por DNI, nombres o apellidos" maxlength="100"></div>
            <div class="col-md-3"><label for="estado" class="visually-hidden">Estado</label>
                <select id="estado" name="estado" class="form-select">
                    <option value="">Todos</option>
                    <option value="activo" @selected($estado === 'activo')>Activos</option>
                    <option value="inactivo" @selected($estado === 'inactivo')>Inactivos</option>
                </select></div>
            <div class="col-md-3 d-flex gap-2"><button class="btn btn-primary"><i class="bi bi-search"></i> Buscar</button>
                <a href="{{ route('docentes.index') }}" class="btn btn-outline-secondary">Limpiar</a></div>
        </form>
    </div>
    <div class="card-body p-0 table-responsive">
        <table class="table table-striped table-hover align-middle mb-0">
            <thead class="table-cabecera"><tr><th>DNI</th><th>Apellidos y nombres</th><th>Especialidad</th><th>Condición</th><th>Correo</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
            <tbody>
            @forelse ($docentes as $d)
                <tr>
                    <td>{{ $d->dni }}</td>
                    <td class="fw-semibold">{{ $d->nombreCompleto() }}</td>
                    <td>{{ $d->especialidad ?: '—' }}</td>
                    <td>{{ $d->condicion->label() }}</td>
                    <td class="small">{{ $d->user->email }}</td>
                    <td><span class="badge text-bg-{{ $d->user->estado ? 'success' : 'secondary' }}">{{ $d->user->estado ? 'Activo' : 'Inactivo' }}</span></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('docentes.edit', $d) }}" class="btn btn-sm btn-outline-primary" title="Editar" aria-label="Editar a {{ $d->nombreCompleto() }}"><i class="bi bi-pencil"></i></a>
                        @if ($d->user->estado)
                            <form method="POST" action="{{ route('docentes.enlace', $d) }}" class="d-inline">
                                @csrf<button class="btn btn-sm btn-outline-secondary" title="Reenviar enlace para crear contraseña" aria-label="Reenviar enlace a {{ $d->nombreCompleto() }}"><i class="bi bi-envelope-arrow-up"></i></button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('docentes.estado', $d) }}" class="d-inline" onsubmit="return confirm('{{ $d->user->estado ? '¿Desactivar a este docente? Ya no podrá ingresar.' : '¿Activar a este docente?' }}')">
                            @csrf @method('PATCH')
                            <button class="btn btn-sm btn-outline-{{ $d->user->estado ? 'danger' : 'success' }}" title="{{ $d->user->estado ? 'Desactivar' : 'Activar' }}" aria-label="{{ $d->user->estado ? 'Desactivar' : 'Activar' }} a {{ $d->nombreCompleto() }}">
                                <i class="bi bi-{{ $d->user->estado ? 'person-x' : 'person-check' }}"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <x-vacio columnas="7" icono="person-video3" texto="No se encontraron docentes." />
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-body">{{ $docentes->links() }}</div>
</div>
@stop
