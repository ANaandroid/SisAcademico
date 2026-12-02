{{-- Cabecera y pestañas del curso. $asignacion (con periodo, curso.programa, docente, horarios), $activa. --}}
@php
    $puedeEditar = auth()->user()->can('editar', $asignacion);
    $pestanas = [
        'estudiantes' => ['Estudiantes', 'people', route('mis-cursos.show', $asignacion)],
    ];
    if (Route::has('evaluaciones.index')) { $pestanas['evaluaciones'] = ['Evaluaciones', 'list-check', route('evaluaciones.index', $asignacion)]; }
    if (Route::has('notas.edit')) { $pestanas['notas'] = ['Notas', '123', route('notas.edit', $asignacion)]; }
    if (Route::has('asistencia.index')) { $pestanas['asistencia'] = ['Asistencia', 'calendar-check', route('asistencia.index', $asignacion)]; }
@endphp
<div class="card shadow-sm mb-3"><div class="card-body d-flex flex-wrap gap-3 align-items-center">
    <div class="flex-grow-1">
        <div class="text-muted small">{{ $asignacion->periodo->nombre }} · {{ $asignacion->curso->programa->nombre }} · ciclo {{ $asignacion->curso->ciclo }}</div>
        <div class="fs-5 fw-semibold">{{ $asignacion->curso->nombre }} · sección {{ $asignacion->seccion }}</div>
        <div class="small">{{ $asignacion->docente->nombreCompleto() }}
            @if ($asignacion->horarios->isNotEmpty()) · <i class="bi bi-clock" aria-hidden="true"></i> {{ $asignacion->horarios->map(fn ($h) => $h->texto())->implode(' · ') }}@endif</div>
    </div>
    <div class="text-end">
        <x-badge :estado="$asignacion->estado" />
        @unless ($puedeEditar)<div class="small text-muted mt-1"><i class="bi bi-lock" aria-hidden="true"></i> Solo lectura</div>@endunless
        @if (Route::has('registro.pdf'))<div class="mt-2"><a href="{{ route('registro.pdf', $asignacion) }}" class="btn btn-sm btn-outline-danger" target="_blank" rel="noopener"><i class="bi bi-file-earmark-pdf"></i> Registro auxiliar</a></div>@endif
    </div>
</div>
<div class="card-footer bg-body pb-0 border-top-0">
    <ul class="nav nav-tabs card-header-tabs">
        @foreach ($pestanas as $clave => [$texto, $icono, $url])
            <li class="nav-item"><a @class(['nav-link', 'active' => $activa === $clave]) @if ($activa === $clave) aria-current="page" @endif href="{{ $url }}"><i class="bi bi-{{ $icono }}" aria-hidden="true"></i> {{ $texto }}</a></li>
        @endforeach
    </ul>
</div></div>
