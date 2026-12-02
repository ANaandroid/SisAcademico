@extends('layouts.panel')
@section('page_title', 'Estudiante')
@section('page_heading', $estudiante->exists ? 'Editar estudiante' : 'Nuevo estudiante local')
@section('page_content')
<form method="POST" action="{{ $estudiante->exists ? route('estudiantes.update', $estudiante) : route('estudiantes.store') }}" class="card shadow-sm" novalidate>
    @csrf @if ($estudiante->exists) @method('PUT') @endif
    <div class="card-body row g-3">
        <x-input name="dni" label="DNI" :value="$estudiante->dni" required inputmode="numeric" maxlength="8" col="col-md-3" />
        <x-input name="nombres" label="Nombres" :value="$estudiante->nombres" required maxlength="100" col="col-md-4" />
        <x-input name="apellidos" label="Apellidos" :value="$estudiante->apellidos" required maxlength="100" col="col-md-5" />
        <x-select name="programa_id" label="Programa de estudios" :options="$programas" :value="$estudiante->programa_id" required col="col-md-6" />
        <x-input name="ciclo_actual" label="Ciclo" type="number" :value="$estudiante->ciclo_actual" required min="1" max="12" col="col-md-2" />
        <x-select name="estado" label="Estado" :options="$estados" :value="$estudiante->estado?->value" :placeholder="null" required col="col-md-4" />
        <p class="small text-muted mb-0">Por la Ley N.° 29733 aquí solo se guardan los datos que necesita el docente (sin correo ni teléfono).</p>
    </div>
    <div class="card-footer bg-body d-flex gap-2">
        <button class="btn btn-primary" data-cargando="Guardando…"><i class="bi bi-save"></i> Guardar</button>
        <a href="{{ route('estudiantes.index') }}" class="btn btn-outline-secondary">Cancelar</a>
    </div>
</form>
@stop
