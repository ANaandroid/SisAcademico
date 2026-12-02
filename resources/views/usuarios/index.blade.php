@extends('layouts.panel')
@section('page_title', 'Usuarios')
@section('page_heading', 'Usuarios y roles')
@section('page_actions')<a href="{{ route('usuarios.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nuevo usuario</a>@stop

@section('page_content')
<div class="card shadow-sm">
    <div class="card-header bg-body">
        <form method="GET" class="row g-2">
            <div class="col-md-8"><label for="buscar" class="visually-hidden">Buscar por nombre o correo</label><input type="search" id="buscar" name="buscar" value="{{ $buscar }}" class="form-control" placeholder="Buscar por nombre o correo" maxlength="100"></div>
            <div class="col-md-4 d-flex gap-2"><button class="btn btn-primary"><i class="bi bi-search"></i> Buscar</button>
                <a href="{{ route('usuarios.index') }}" class="btn btn-outline-secondary">Limpiar</a></div>
        </form>
    </div>
    <div class="card-body p-0 table-responsive">
        <table class="table table-striped table-hover mb-0">
            <thead class="table-cabecera"><tr><th>Nombre</th><th>Correo</th><th>Rol</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
            <tbody>
            @forelse ($usuarios as $u)
                <tr>
                    <td>{{ $u->name }}</td><td>{{ $u->email }}</td><td>{{ $u->role->label() }}</td>
                    <td><span class="badge text-bg-{{ $u->estado ? 'success' : 'secondary' }}">{{ $u->estado ? 'Activo' : 'Inactivo' }}</span></td>
                    <td class="text-end">
                        {{-- Los datos de un docente (nombre, correo, DNI) se editan en su ficha para que no queden distintos. --}}
                        <a href="{{ $u->docente ? route('docentes.edit', $u->docente) : route('usuarios.edit', $u) }}" class="btn btn-sm btn-outline-primary" aria-label="Editar a {{ $u->name }}"><i class="bi bi-pencil"></i></a>
                        @if ($u->estado && ! $u->docente)
                        <form method="POST" action="{{ route('usuarios.destroy', $u) }}" class="d-inline" onsubmit="return confirm('¿Desactivar este usuario?')">
                            @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-person-x"></i></button>
                        </form>
                        @endif
                    </td>
                </tr>
            @empty
                <x-vacio columnas="5" icono="person-x" texto="No se encontraron usuarios." />
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-body">{{ $usuarios->links() }}</div>
</div>
@stop
