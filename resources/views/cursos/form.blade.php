@extends('layouts.panel')
@section('page_title', 'Curso')
@section('page_heading', $curso->exists ? 'Editar curso' : 'Nuevo curso local')
@section('page_content')
<form method="POST" action="{{ $curso->exists ? route('cursos.update', $curso) : route('cursos.store') }}" class="card shadow-sm" novalidate>
    @csrf @if ($curso->exists) @method('PUT') @endif
    <div class="card-body row g-3">
        <x-select name="programa_id" label="Programa de estudios" :options="$programas" :value="$curso->programa_id" required col="col-md-8" />
        <x-input name="ciclo" label="Ciclo" type="number" :value="$curso->ciclo" required min="1" max="12" col="col-md-4" />
        <x-input name="nombre" label="Nombre del curso (unidad didáctica)" :value="$curso->nombre" required maxlength="150" col="col-md-8" />
        <x-input name="creditos" label="Créditos" type="number" :value="$curso->creditos" required min="0" max="30" col="col-md-2" />
        <x-input name="horas" label="Horas por semana" type="number" :value="$curso->horas" required min="1" max="40" col="col-md-2" />
        <x-check name="activo" label="Curso activo" :checked="$curso->activo" />
    </div>
    <div class="card-footer bg-body d-flex gap-2">
        <button class="btn btn-primary" data-cargando="Guardando…"><i class="bi bi-save"></i> Guardar</button>
        <a href="{{ route('cursos.index') }}" class="btn btn-outline-secondary">Cancelar</a>
    </div>
</form>
@stop
