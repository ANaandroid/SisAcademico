@extends('layouts.panel')
@section('page_title', 'Matrícula local')
@section('page_heading', 'Matrícula local')
@section('page_content')
<div class="alert alert-light border small"><i class="bi bi-info-circle me-1"></i>
    Solo para trabajar sin conexión: se matricula en <b>períodos locales</b>. En los períodos del Sistema de Matrículas, la matrícula se hace allá y llega al sincronizar.</div>

@if ($periodos->isEmpty())
    <div class="alert alert-warning">No hay períodos locales. <a href="{{ route('periodos.create') }}">Registre uno</a> primero.</div>
@else
<form method="GET" class="card shadow-sm mb-3"><div class="card-body row g-2 align-items-end">
    <x-select name="periodo_id" label="1. Período local" :options="$periodos" :value="$periodoId" :placeholder="null" col="col-md-3" />
    <div class="col-md-7"><label for="estudiante_id" class="form-label">2. Estudiante</label>
        <select id="estudiante_id" name="estudiante_id" class="form-select" required><option value="">Seleccione…</option>
            @foreach ($estudiantes as $e)<option value="{{ $e->id }}" @selected($e->is($estudiante))>{{ $e->dni }} · {{ $e->nombreCompleto() }}</option>@endforeach
        </select></div>
    <div class="col-md-2"><button class="btn btn-outline-primary w-100">Ver cursos</button></div>
</div></form>

@if ($estudiante)
<form method="POST" action="{{ route('matriculados.store') }}" class="card shadow-sm" novalidate>
    @csrf
    <input type="hidden" name="periodo_id" value="{{ $periodoId }}"><input type="hidden" name="estudiante_id" value="{{ $estudiante->id }}">
    <div class="card-header bg-body"><h2 class="h6 mb-0">3. Cursos de {{ $estudiante->programa->nombre }} (ciclo actual: {{ $estudiante->ciclo_actual }})</h2></div>
    <div class="card-body">
        @error('cursos')<div class="alert alert-danger py-2">{{ $message }}</div>@enderror
        @error('periodo_id')<div class="alert alert-danger py-2">{{ $message }}</div>@enderror
        @foreach ($cursos as $ciclo => $grupo)
            <h3 class="h6 mt-2">Ciclo {{ $ciclo }}</h3>
            @foreach ($grupo as $c)
                <div class="d-flex align-items-center gap-3 mb-1">
                    <div class="form-check flex-grow-1">
                        <input class="form-check-input" type="checkbox" name="cursos[]" value="{{ $c->id }}" id="curso{{ $c->id }}"
                            @checked(in_array($c->id, old('cursos', $ciclo == $estudiante->ciclo_actual ? $grupo->pluck('id')->all() : [])))
                            @disabled(in_array($c->id, $yaMatriculado))>
                        <label class="form-check-label" for="curso{{ $c->id }}">{{ $c->nombre }} <span class="text-muted small">· {{ $c->horas }} h</span>
                            @if (in_array($c->id, $yaMatriculado))<span class="badge text-bg-success">Ya matriculado</span>@endif</label>
                    </div>
                    @if ($ciclo < $estudiante->ciclo_actual)
                        <input type="hidden" name="tipo[{{ $c->id }}]" value="repitencia"><span class="badge text-bg-warning">Repitencia</span>
                    @endif
                </div>
            @endforeach
        @endforeach
    </div>
    <div class="card-footer bg-body d-flex gap-2">
        <button class="btn btn-primary" data-cargando="Matriculando…"><i class="bi bi-journal-check"></i> Matricular</button>
        <a href="{{ route('matriculados.index') }}" class="btn btn-outline-secondary">Cancelar</a>
    </div>
</form>
@endif
@endif
@stop
