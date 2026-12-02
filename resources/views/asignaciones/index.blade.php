@extends('layouts.panel')
@section('page_title', 'Asignación de cursos')
@section('page_heading', 'Asignación de cursos')
@section('page_actions')<a href="{{ route('asignaciones.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Asignar curso</a>@stop
@section('page_content')
@if ($periodo && $sinDocente > 0)
    <div class="alert alert-warning d-flex gap-2"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
        <div>{{ $sinDocente }} curso(s) con estudiantes matriculados en {{ $periodo->nombre }} todavía no tienen docente.</div></div>
@endif
<div class="card shadow-sm">
    <div class="card-header bg-body">
        <form method="GET" class="row g-2">
            <div class="col-md-2"><label for="periodo_id" class="visually-hidden">Período</label>
                <select id="periodo_id" name="periodo_id" class="form-select">
                    @foreach ($periodos as $p)<option value="{{ $p->id }}" @selected($p->is($periodo))>{{ $p->nombre }}{{ $p->estaActivo() ? ' (activo)' : '' }}</option>@endforeach
                </select></div>
            <div class="col-md-4"><label for="programa_id" class="visually-hidden">Programa</label>
                <select id="programa_id" name="programa_id" class="form-select"><option value="">Todos los programas</option>
                    @foreach ($programas as $id => $nombre)<option value="{{ $id }}" @selected($programaId === $id)>{{ $nombre }}</option>@endforeach
                </select></div>
            <div class="col-md-4"><label for="docente_id" class="visually-hidden">Docente</label>
                <select id="docente_id" name="docente_id" class="form-select"><option value="">Todos los docentes</option>
                    @foreach ($docentes as $id => $nombre)<option value="{{ $id }}" @selected($docenteId === $id)>{{ $nombre }}</option>@endforeach
                </select></div>
            <div class="col-md-2 d-flex gap-2"><button class="btn btn-primary"><i class="bi bi-funnel"></i> Filtrar</button><a href="{{ route('asignaciones.index') }}" class="btn btn-outline-secondary" aria-label="Limpiar filtros"><i class="bi bi-x-lg"></i></a></div>
        </form>
    </div>
    <div class="card-body p-0 table-responsive">
        <table class="table table-striped align-middle mb-0">
            <thead class="table-cabecera"><tr><th>Curso</th><th>Programa</th><th class="text-center">Ciclo</th><th class="text-center">Sección</th><th>Docente</th><th class="text-center">Horas/sem.</th><th class="text-center">Estudiantes</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
            <tbody>
            @forelse ($asignaciones ?? [] as $a)
                <tr>
                    <td class="fw-semibold">{{ $a->curso->nombre }}</td>
                    <td class="small">{{ $a->curso->programa->nombre }}</td>
                    <td class="text-center">{{ $a->curso->ciclo }}</td>
                    <td class="text-center"><span class="badge text-bg-light border">{{ $a->seccion }}</span></td>
                    <td>{{ $a->docente->nombreCompleto() }}</td>
                    <td class="text-center">{{ $a->curso->horas }}</td>
                    <td class="text-center"><a href="{{ route('matriculados.index', ['periodo_id' => $a->periodo_id, 'curso_id' => $a->curso_id]) }}">{{ $a->matriculados_count }}</a></td>
                    <td><x-badge :estado="$a->estado" /></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('mis-cursos.show', $a) }}" class="btn btn-sm btn-outline-secondary" aria-label="Registro de {{ $a->curso->nombre }}" title="Registro del curso"><i class="bi bi-journal-text"></i></a>
                        <a href="{{ route('horarios.edit', $a) }}" class="btn btn-sm btn-outline-secondary" aria-label="Horario de {{ $a->curso->nombre }}" title="Horario"><i class="bi bi-calendar-week"></i></a>
                        @if ($a->estaAbierta() && $periodo->estaActivo())
                            <a href="{{ route('asignaciones.edit', $a) }}" class="btn btn-sm btn-outline-primary" aria-label="Cambiar docente de {{ $a->curso->nombre }}"><i class="bi bi-pencil"></i></a>
                            <form method="POST" action="{{ route('asignaciones.destroy', $a) }}" class="d-inline" onsubmit="return confirm('¿Quitar al docente de {{ e($a->curso->nombre) }}?')">
                                @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" aria-label="Eliminar la asignación de {{ $a->curso->nombre }}"><i class="bi bi-trash"></i></button>
                            </form>
                        @else
                            <span class="text-muted small"><i class="bi bi-lock" aria-hidden="true"></i> Cerrada</span>
                        @endif
                    </td>
                </tr>
            @empty
                <x-vacio columnas="9" icono="diagram-3" :texto="$periodo ? 'No hay asignaciones con esos filtros.' : 'No hay períodos. Sincronice con el Sistema de Matrículas.'" />
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($asignaciones)<div class="card-footer bg-body">{{ $asignaciones->links() }}</div>@endif
</div>
@stop
