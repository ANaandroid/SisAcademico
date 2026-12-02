@extends('layouts.panel')
@section('page_title', 'Programa')
@section('page_heading', $programa->exists ? 'Editar programa' : 'Nuevo programa local')
@section('page_content')
<form method="POST" action="{{ $programa->exists ? route('programas.update', $programa) : route('programas.store') }}" class="card shadow-sm" novalidate>
    @csrf @if ($programa->exists) @method('PUT') @endif
    <div class="card-body row g-3">
        <x-input name="nombre" label="Nombre del programa" :value="$programa->nombre" required maxlength="150" col="col-md-9" />
        <x-input name="duracion_ciclos" label="Duración (ciclos)" type="number" :value="$programa->duracion_ciclos" required min="1" max="12" col="col-md-3" />
        <x-check name="activo" label="Programa activo" :checked="$programa->activo" />
    </div>
    <div class="card-footer bg-body d-flex gap-2">
        <button class="btn btn-primary" data-cargando="Guardando…"><i class="bi bi-save"></i> Guardar</button>
        <a href="{{ route('programas.index') }}" class="btn btn-outline-secondary">Cancelar</a>
    </div>
</form>
@stop
