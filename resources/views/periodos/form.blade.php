@extends('layouts.panel')
@section('page_title', 'Período')
@section('page_heading', $periodo->exists ? 'Editar período '.$periodo->nombre : 'Nuevo período local')
@section('page_content')
<form method="POST" action="{{ $periodo->exists ? route('periodos.update', $periodo) : route('periodos.store') }}" class="card shadow-sm" novalidate>
    @csrf @if ($periodo->exists) @method('PUT') @endif
    <div class="card-body row g-3">
        <x-input name="nombre" label="Nombre" :value="$periodo->nombre" required maxlength="10" placeholder="2027-1" col="col-md-3" ayuda="Año y semestre." />
        <x-input name="fecha_inicio" label="Inicio de clases" type="date" :value="$periodo->fecha_inicio?->toDateString()" required col="col-md-3" />
        <x-input name="fecha_fin" label="Fin de clases" type="date" :value="$periodo->fecha_fin?->toDateString()" required col="col-md-3" />
        <x-select name="estado" label="Estado" :options="$estados" :value="$periodo->estado?->value" :placeholder="null" required col="col-md-3" />
    </div>
    <div class="card-footer bg-body d-flex gap-2">
        <button class="btn btn-primary" data-cargando="Guardando…"><i class="bi bi-save"></i> Guardar</button>
        <a href="{{ route('periodos.index') }}" class="btn btn-outline-secondary">Cancelar</a>
    </div>
</form>
@stop
