@extends('layouts.panel')
@section('page_title', 'Mi cuenta')
@section('page_heading', 'Mi cuenta')

@section('page_content')
<div class="row g-3">
    <div class="col-lg-5">
        <div class="card shadow-sm">
            <div class="card-header bg-body"><h2 class="h6 mb-0"><i class="bi bi-person me-1"></i> Mis datos</h2></div>
            <ul class="list-group list-group-flush">
                <li class="list-group-item"><span class="text-muted small d-block">Nombre</span>{{ $usuario->name }}</li>
                <li class="list-group-item"><span class="text-muted small d-block">Correo (para iniciar sesión y recibir avisos)</span>{{ $usuario->email }}</li>
                <li class="list-group-item"><span class="text-muted small d-block">Rol</span>{{ $usuario->role->label() }}</li>
            </ul>
            <div class="card-footer bg-body small text-muted">Para corregir su nombre o correo, acérquese a la Unidad Académica.</div>
        </div>
    </div>
    <div class="col-lg-7">
        <form method="POST" action="{{ route('perfil.password') }}" class="card shadow-sm">
            @csrf @method('PUT')
            <div class="card-header bg-body"><h2 class="h6 mb-0"><i class="bi bi-key me-1"></i> Cambiar contraseña</h2></div>
            <div class="card-body row g-3">
                <x-input name="password_actual" label="Contraseña actual" type="password" required autocomplete="current-password" col="col-12" />
                <x-input name="password" label="Nueva contraseña" type="password" required autocomplete="new-password" minlength="8" />
                <x-input name="password_confirmation" label="Repita la nueva contraseña" type="password" required autocomplete="new-password" minlength="8" />
                <div class="col-12 small text-muted">Mínimo 8 caracteres, con letras y números.</div>
            </div>
            <div class="card-footer bg-body"><button class="btn btn-primary"><i class="bi bi-save"></i> Actualizar contraseña</button></div>
        </form>
    </div>
</div>
@stop
