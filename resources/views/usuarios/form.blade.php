@extends('layouts.panel')
@section('page_title', 'Usuario')
@section('page_heading', $usuario->exists ? 'Editar usuario' : 'Nuevo usuario')

@section('page_content')
<form method="POST" action="{{ $usuario->exists ? route('usuarios.update', $usuario) : route('usuarios.store') }}" class="card shadow-sm" novalidate>
    @csrf @if ($usuario->exists) @method('PUT') @endif
    <div class="card-body row g-3">
        <x-input name="name" label="Nombre completo" :value="$usuario->name" required maxlength="255" />
        <x-input name="email" label="Correo electrónico" type="email" :value="$usuario->email" required />
        <x-select name="role" label="Rol" :options="$roles" :value="$usuario->role?->value" required />
        <div class="col-md-6"></div>
        <x-input name="password" label="Contraseña {{ $usuario->exists ? '(dejar en blanco para no cambiar)' : '' }}" type="password" minlength="8" ayuda="Mínimo 8 caracteres, con letras y números." />
        <x-input name="password_confirmation" label="Confirmar contraseña" type="password" minlength="8" />
        <x-check name="estado" label="Usuario activo" :checked="$usuario->estado ?? true" />
    </div>
    <div class="card-footer bg-body d-flex gap-2">
        <button class="btn btn-primary"><i class="bi bi-save"></i> Guardar</button>
        <a href="{{ route('usuarios.index') }}" class="btn btn-outline-secondary">Cancelar</a>
    </div>
</form>
@stop
