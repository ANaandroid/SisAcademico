@extends('layouts.panel')
@section('page_title', 'Cursos')
@section('page_heading', 'Cursos (unidades didácticas)')
@section('page_actions')<a href="{{ route('cursos.create', ['programa_id' => $programaId]) }}" class="btn btn-outline-primary"><i class="bi bi-plus-lg"></i> Nuevo curso local</a>@stop
@section('page_content')
<x-aviso-replica />
<div class="card shadow-sm">
    <div class="card-header bg-body">
        <form method="GET" class="row g-2">
            <div class="col-md-5"><label for="programa_id" class="visually-hidden">Programa</label>
                <select id="programa_id" name="programa_id" class="form-select"><option value="">Todos los programas</option>
                    @foreach ($programas as $id => $nombre)<option value="{{ $id }}" @selected($programaId === $id)>{{ $nombre }}</option>@endforeach
                </select></div>
            <div class="col-md-2"><label for="ciclo" class="visually-hidden">Ciclo</label>
                <select id="ciclo" name="ciclo" class="form-select"><option value="">Todo ciclo</option>
                    @foreach (range(1, 6) as $c)<option value="{{ $c }}" @selected($ciclo === $c)>Ciclo {{ $c }}</option>@endforeach
                </select></div>
            <div class="col-md-3"><label for="buscar" class="visually-hidden">Buscar curso</label><input type="search" id="buscar" name="buscar" value="{{ $buscar }}" class="form-control" placeholder="Nombre del curso" maxlength="100"></div>
            <div class="col-md-2 d-flex gap-2"><button class="btn btn-primary"><i class="bi bi-funnel"></i> Filtrar</button><a href="{{ route('cursos.index') }}" class="btn btn-outline-secondary" aria-label="Limpiar filtros"><i class="bi bi-x-lg"></i></a></div>
        </form>
    </div>
    <div class="card-body p-0 table-responsive">
        <table class="table table-striped align-middle mb-0">
            <thead class="table-cabecera"><tr><th>Curso</th><th>Programa</th><th class="text-center">Ciclo</th><th class="text-center">Créditos</th><th class="text-center">Horas/sem.</th><th>Origen</th><th class="text-end">Acciones</th></tr></thead>
            <tbody>
            @forelse ($cursos as $c)
                <tr @class(['text-muted' => ! $c->activo])>
                    <td class="fw-semibold">{{ $c->nombre }} @unless ($c->activo)<span class="badge text-bg-secondary">Inactivo</span>@endunless</td>
                    <td class="small">{{ $c->programa->nombre }}</td><td class="text-center">{{ $c->ciclo }}</td>
                    <td class="text-center">{{ $c->creditos }}</td><td class="text-center">{{ $c->horas }}</td>
                    <td><x-origen :modelo="$c" /></td>
                    <td class="text-end text-nowrap"><x-acciones-local :modelo="$c" :editar="route('cursos.edit', $c)" :eliminar="route('cursos.destroy', $c)" :nombre="'el curso '.$c->nombre" /></td>
                </tr>
            @empty
                <x-vacio columnas="7" icono="book" texto="No hay cursos con esos filtros." />
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-body">{{ $cursos->links() }}</div>
</div>
@stop
