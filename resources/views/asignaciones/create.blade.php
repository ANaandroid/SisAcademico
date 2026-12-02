@extends('layouts.panel')
@section('page_title', 'Asignar curso')
@section('page_heading', 'Asignar curso a un docente')
@section('page_content')
@if (! $periodo)
    <div class="alert alert-warning">No hay un período activo. Sincronice con el Sistema de Matrículas o <a href="{{ route('periodos.index') }}">active un período local</a>.</div>
@else
<form method="GET" class="card shadow-sm mb-3"><div class="card-body row g-2 align-items-end">
    <div class="col-md-2"><label class="form-label" for="periodo">1. Período activo</label>
        <input id="periodo" class="form-control" value="{{ $periodo->nombre }}" readonly></div>
    <div class="col-md-6"><label for="programa_id" class="form-label">2. Programa de estudios</label>
        <select id="programa_id" name="programa_id" class="form-select" required><option value="">Seleccione…</option>
            @foreach ($programas as $p)<option value="{{ $p->id }}" @selected($p->is($programa))>{{ $p->nombre }}</option>@endforeach
        </select></div>
    <div class="col-md-2"><label for="ciclo" class="form-label">3. Ciclo</label>
        <select id="ciclo" name="ciclo" class="form-select" required><option value="">Seleccione…</option>
            @foreach (range(1, $programa?->duracion_ciclos ?? 6) as $c)<option value="{{ $c }}" @selected($ciclo === $c)>Ciclo {{ $c }}</option>@endforeach
        </select></div>
    <div class="col-md-2"><button class="btn btn-outline-primary w-100"><i class="bi bi-search"></i> Ver cursos</button></div>
</div></form>

@if ($programa && $ciclo)
<div class="row g-3">
    <div class="col-lg-7">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-body"><h2 class="h6 mb-0">Cursos del ciclo {{ $ciclo }} en {{ $periodo->nombre }}</h2></div>
            <div class="card-body p-0 table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-cabecera"><tr><th>Curso</th><th class="text-center">Horas</th><th class="text-center">Estudiantes</th><th>Docente asignado</th></tr></thead>
                    <tbody>
                    @forelse ($cursos as $c)
                        <tr>
                            <td>{{ $c->nombre }}</td><td class="text-center">{{ $c->horas }}</td><td class="text-center">{{ $c->matriculados_count }}</td>
                            <td class="small">
                                @forelse ($c->asignaciones as $a)
                                    <div><span class="badge text-bg-light border">{{ $a->seccion }}</span> {{ $a->docente->nombreCompleto() }}</div>
                                @empty
                                    <span @class(['badge', 'text-bg-warning' => $c->matriculados_count > 0, 'text-bg-secondary' => $c->matriculados_count === 0])>Sin docente</span>
                                @endforelse
                            </td>
                        </tr>
                    @empty
                        <x-vacio columnas="4" icono="book" texto="Este ciclo no tiene cursos activos." />
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <form method="POST" action="{{ route('asignaciones.store') }}" class="card shadow-sm" novalidate>
            @csrf
            <div class="card-header bg-body"><h2 class="h6 mb-0">4. Curso, docente y sección</h2></div>
            <div class="card-body row g-3">
                <div class="col-12"><label for="curso_id" class="form-label">Curso</label>
                    <select id="curso_id" name="curso_id" class="form-select @error('curso_id') is-invalid @enderror" required><option value="">Seleccione…</option>
                        @foreach ($cursos as $c)<option value="{{ $c->id }}" @selected((int) old('curso_id', $cursoId) === $c->id)>{{ $c->nombre }} ({{ $c->horas }} h){{ $c->asignaciones->isEmpty() ? '' : ' · ya tiene sección '.$c->asignaciones->pluck('seccion')->implode(', ') }}</option>@endforeach
                    </select>@error('curso_id')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                @include('asignaciones._docente', ['actual' => null])
            </div>
            <div class="card-footer bg-body d-flex gap-2">
                <button class="btn btn-primary" data-cargando="Asignando…"><i class="bi bi-check2-circle"></i> Asignar</button>
                <a href="{{ route('asignaciones.index') }}" class="btn btn-outline-secondary">Volver</a>
            </div>
        </form>
    </div>
</div>
@endif
@endif
@stop
