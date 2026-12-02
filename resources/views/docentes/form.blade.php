@extends('layouts.panel')
@section('page_title', 'Docente')
@section('page_heading', $docente->exists ? 'Editar docente' : 'Nuevo docente')

@section('page_content')
<form method="POST" action="{{ $docente->exists ? route('docentes.update', $docente) : route('docentes.store') }}" class="card shadow-sm" novalidate>
    @csrf @if ($docente->exists) @method('PUT') @endif
    <div class="card-body row g-3">
        <x-input name="dni" label="DNI" :value="$docente->dni" required inputmode="numeric" maxlength="8" pattern="\d{8}" col="col-md-4" />
        <x-input name="nombres" label="Nombres" :value="$docente->nombres" required maxlength="80" col="col-md-4" />
        <x-input name="apellidos" label="Apellidos" :value="$docente->apellidos" required maxlength="80" col="col-md-4" />
        <x-input name="email" label="Correo electrónico (para ingresar)" type="email" :value="$docente->user?->email" required maxlength="255"
                 :ayuda="$docente->exists ? null : 'Le llegará un enlace para crear su contraseña.'" />
        <x-input name="telefono" label="Celular (opcional)" :value="$docente->telefono" inputmode="numeric" maxlength="9" col="col-md-3" />
        <x-select name="condicion" label="Condición" :options="$condiciones" :value="$docente->condicion?->value" :placeholder="null" required col="col-md-3" />
        <x-input name="especialidad" label="Especialidad (opcional)" :value="$docente->especialidad" maxlength="120" col="col-md-12" />
    </div>
    <div class="card-footer bg-body d-flex gap-2">
        <button class="btn btn-primary" data-cargando="Guardando…"><i class="bi bi-save"></i> Guardar</button>
        <a href="{{ route('docentes.index') }}" class="btn btn-outline-secondary">Cancelar</a>
    </div>
</form>
@stop
