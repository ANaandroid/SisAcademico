{{-- Éxito e información: notificación flotante que se cierra sola (public/js/iestp.js).
     Errores: alerta fija en la página, porque el usuario debe leerla antes de seguir. --}}
@php
    $avisos = collect([
        'success' => ['success', 'bi-check-circle-fill'],
        'info' => ['primary', 'bi-info-circle-fill'],
    ])->filter(fn ($estilo, $clave) => session($clave));
@endphp

@if ($avisos->isNotEmpty())
    <div class="toast-container toast-zona position-fixed top-0 end-0 p-3">
        @foreach ($avisos as $clave => [$color, $icono])
            <div class="toast show text-bg-{{ $color }}" role="status" aria-live="polite" aria-atomic="true" data-autocierre="{{ max(6000, mb_strlen((string) session($clave)) * 70) }}">
                <div class="toast-body">
                    <i class="bi {{ $icono }}" aria-hidden="true"></i>
                    <div class="flex-grow-1">{{ session($clave) }}</div>
                    <button type="button" class="btn-close btn-close-white ms-1" data-bs-dismiss="toast" aria-label="Cerrar"></button>
                </div>
            </div>
        @endforeach
    </div>
@endif

@if (session('error'))
    <div class="alert alert-danger alert-dismissible fade show d-flex gap-2" role="alert">
        <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
        <div>{{ session('error') }}</div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
    </div>
@endif

@if ($errors->any())
    <div class="alert alert-danger d-flex gap-2" role="alert">
        <i class="bi bi-exclamation-octagon-fill" aria-hidden="true"></i>
        <div>
            <strong>Revise los datos del formulario:</strong>
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
