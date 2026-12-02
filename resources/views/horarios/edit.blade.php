@extends('layouts.panel')
@section('page_title', 'Horario')
@section('page_heading', 'Horario del curso')
@section('page_actions')<a href="{{ route('asignaciones.index', ['periodo_id' => $asignacion->periodo_id]) }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Asignaciones</a>@stop
@section('page_content')
@php $horasCurso = \App\Services\Academico\HorarioService::horas($minutosCurso); @endphp
<div class="card shadow-sm mb-3"><div class="card-body d-flex flex-wrap gap-4 align-items-center">
    <div class="flex-grow-1">
        <div class="text-muted small">{{ $asignacion->periodo->nombre }} · {{ $asignacion->curso->programa->nombre }} · ciclo {{ $asignacion->curso->ciclo }}</div>
        <div class="fs-5 fw-semibold">{{ $asignacion->curso->nombre }} · sección {{ $asignacion->seccion }}</div>
        <div>{{ $asignacion->docente->nombreCompleto() }}</div>
    </div>
    <div class="text-center"><div class="text-muted small">Horas del curso</div>
        <div class="fs-4 fw-semibold @if ($asignacion->curso->horas && $minutosCurso < $asignacion->curso->horas * 60) text-warning-emphasis @endif">{{ $horasCurso }} / {{ $asignacion->curso->horas }} h</div></div>
    <div class="text-center"><div class="text-muted small">Carga del docente</div>
        <div class="fs-4 fw-semibold">{{ \App\Services\Academico\HorarioService::horas($minutosDocente) }} / {{ $maximo }} h</div></div>
</div></div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-header bg-body"><h2 class="h6 mb-0">Bloques de este curso</h2></div>
            <ul class="list-group list-group-flush">
                @forelse ($asignacion->horarios as $h)
                    <li class="list-group-item d-flex align-items-center gap-2">
                        <i class="bi bi-clock text-primary" aria-hidden="true"></i><span class="flex-grow-1">{{ $h->texto() }}</span>
                        @if ($editable)
                            <form method="POST" action="{{ route('horarios.destroy', $h) }}" onsubmit="return confirm('¿Quitar el bloque {{ e($h->texto()) }}?')">
                                @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" aria-label="Quitar {{ $h->texto() }}"><i class="bi bi-trash"></i></button>
                            </form>
                        @endif
                    </li>
                @empty
                    <li class="list-group-item text-muted">Todavía no tiene horario.</li>
                @endforelse
            </ul>
            @if ($editable)
            <form method="POST" action="{{ route('horarios.store', $asignacion) }}" class="card-footer bg-body" novalidate>
                @csrf
                <div class="row g-2">
                    <x-select name="dia" label="Día" :options="\App\Models\Horario::DIAS" :placeholder="null" col="col-6" />
                    <div class="col-6"><label for="aula" class="form-label">Aula</label>
                        <input id="aula" name="aula" class="form-control @error('aula') is-invalid @enderror" value="{{ old('aula') }}" list="aulas" maxlength="30" required placeholder="p. ej. A-201">
                        <datalist id="aulas">@foreach ($aulas as $a)<option value="{{ $a }}">@endforeach</datalist>
                        @error('aula')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <x-input name="hora_inicio" label="Inicio" type="time" step="300" min="07:00" max="22:30" required col="col-6" />
                    <x-input name="hora_fin" label="Fin" type="time" step="300" min="07:00" max="22:30" required col="col-6" />
                    <div class="col-12"><button class="btn btn-primary" data-cargando="Agregando…"><i class="bi bi-plus-lg"></i> Agregar bloque</button></div>
                </div>
            </form>
            @else
                <div class="card-footer bg-body text-muted small"><i class="bi bi-lock" aria-hidden="true"></i> Solo se modifica en asignaciones abiertas del período activo.</div>
            @endif
        </div>
    </div>
</div>
<div class="row g-3 mt-0">
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header bg-body"><h2 class="h6 mb-0">Semana de {{ $asignacion->docente->nombreCompleto() }}</h2></div>
            <div class="card-body p-0">@include('horarios._semana', ['bloques' => $semana, 'mostrar' => 'aula', 'resaltar' => $asignacion->id])</div>
        </div>
    </div>
</div>
@stop
