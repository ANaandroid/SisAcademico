{{-- RF-01: inicio de sesión. Usa el master de AdminLTE (mismos estilos, scripts y tema institucional)
     con una composición propia en dos paneles: identidad del instituto y formulario. --}}
@extends('adminlte::master')

@section('title', 'Iniciar sesión | Académico IESTP-ESPINAR')

@section('body')
<div class="acceso">
    {{-- Panel de identidad (arriba en el celular) --}}
    <section class="acceso-marca" aria-label="IESTP Espinar">
        <div>
            <img src="{{ asset('img/logo-iestp.png') }}" alt="Escudo del IESTP Espinar" class="acceso-escudo">
            <h1>Sistema Académico<br>IESTP Espinar</h1>
            <p class="lema mb-0">Cursos, sílabos, asistencia y notas de cada docente en un solo lugar.</p>

            <ul class="acceso-ventajas">
                <li><i class="bi bi-person-video3" aria-hidden="true"></i>Asignación de cursos y horarios por período</li>
                <li><i class="bi bi-ui-checks-grid" aria-hidden="true"></i>Registro de evaluación y asistencia del docente</li>
                <li><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i>Actas de evaluación y recuperación en PDF</li>
                <li><i class="bi bi-arrow-left-right" aria-hidden="true"></i>Notas enviadas al Sistema de Matrículas</li>
            </ul>
        </div>

        <div class="acceso-pie">
            <img src="{{ asset('img/logo-apsti.jpg') }}" alt="Logo del programa APSTI">
            <span>Programa de Estudios de Arquitectura de Plataformas<br>y Servicios de Tecnologías de Información</span>
        </div>
    </section>

    {{-- Formulario --}}
    <section class="acceso-form">
        <div class="acceso-tarjeta">
            <h2 class="mb-1">Bienvenido</h2>
            <p class="text-body-secondary mb-4">Ingresa con tu cuenta institucional.</p>

            @if (session('status'))
                <div class="alert alert-success d-flex gap-2 small" role="status">
                    <i class="bi bi-check-circle-fill" aria-hidden="true"></i><div>{{ session('status') }}</div>
                </div>
            @endif

            <form action="{{ route('login.attempt') }}" method="post" novalidate>
                @csrf

                <div class="mb-3">
                    <label for="email" class="form-label small fw-semibold">Correo electrónico</label>
                    <div class="input-group has-validation">
                        <span class="input-group-text"><i class="bi bi-envelope" aria-hidden="true"></i></span>
                        <input type="email" name="email" id="email" value="{{ old('email') }}"
                               class="form-control @error('email') is-invalid @enderror"
                               placeholder="usuario@correo.com" autocomplete="username" autofocus required
                               @error('email') aria-describedby="email-error" @enderror>
                        @error('email')
                            <div class="invalid-feedback" id="email-error">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="mb-2">
                    <label for="password" class="form-label small fw-semibold">Contraseña</label>
                    <div class="input-group has-validation">
                        <span class="input-group-text"><i class="bi bi-lock" aria-hidden="true"></i></span>
                        <input type="password" name="password" id="password"
                               class="form-control @error('password') is-invalid @enderror"
                               placeholder="••••••••" autocomplete="current-password" required
                               data-aviso-mayus="aviso-mayus" aria-describedby="aviso-mayus">
                        <button type="button" class="btn btn-outline-secondary btn-ver" data-ver-contrasena="password"
                                aria-label="Mostrar contraseña" aria-pressed="false">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div id="aviso-mayus" class="aviso-mayus form-text text-warning-emphasis" aria-live="polite">
                        <i class="bi bi-capslock-fill" aria-hidden="true"></i> Bloq Mayús está activado.
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center my-3">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember" @checked(old('remember'))>
                        <label class="form-check-label small" for="remember">Recordarme</label>
                    </div>
                    <a href="{{ route('password.request') }}" class="small">¿Olvidaste tu contraseña?</a>
                </div>

                <div class="d-grid">
                    <button type="submit" class="btn btn-primary btn-lg fs-6 py-2" data-cargando="Ingresando…">
                        <i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i> Ingresar
                    </button>
                </div>
            </form>
            <p class="small text-body-secondary text-center mt-3 mb-0">Al ingresar, sus datos se tratan según el <a href="{{ route('privacidad') }}">aviso de privacidad</a> (Ley 29733).</p>

            <p class="text-center text-body-secondary small mt-4 mb-0">
                ¿Aún no tienes cuenta? Solicítala en la Unidad Académica.
            </p>
        </div>
    </section>
</div>
@stop
