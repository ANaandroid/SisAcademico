@extends('layouts.panel')
@section('page_title', 'Horarios')
@section('page_heading', 'Horarios')
@section('page_content')
<div class="card shadow-sm">
    <div class="card-header bg-body">
        <form method="GET" class="row g-2">
            <div class="col-md-2"><label for="periodo_id" class="visually-hidden">Período</label>
                <select id="periodo_id" name="periodo_id" class="form-select">
                    @foreach ($periodos as $p)<option value="{{ $p->id }}" @selected($p->is($periodo))>{{ $p->nombre }}{{ $p->estaActivo() ? ' (activo)' : '' }}</option>@endforeach
                </select></div>
            <div class="col-md-3"><label for="docente_id" class="visually-hidden">Docente</label>
                <select id="docente_id" name="docente_id" class="form-select"><option value="">Docente…</option>
                    @foreach ($docentes as $id => $nombre)<option value="{{ $id }}" @selected($filtros['docente_id'] === $id)>{{ $nombre }}</option>@endforeach
                </select></div>
            <div class="col-md-2"><label for="aula" class="visually-hidden">Aula</label>
                <select id="aula" name="aula" class="form-select"><option value="">Aula…</option>
                    @foreach ($aulas as $a)<option value="{{ $a }}" @selected($filtros['aula'] === $a)>{{ $a }}</option>@endforeach
                </select></div>
            <div class="col-md-3"><label for="programa_id" class="visually-hidden">Programa</label>
                <select id="programa_id" name="programa_id" class="form-select"><option value="">Programa…</option>
                    @foreach ($programas as $id => $nombre)<option value="{{ $id }}" @selected($filtros['programa_id'] === $id)>{{ $nombre }}</option>@endforeach
                </select></div>
            <div class="col-md-1"><label for="ciclo" class="visually-hidden">Ciclo</label>
                <select id="ciclo" name="ciclo" class="form-select"><option value="">Ciclo</option>
                    @foreach (range(1, 6) as $c)<option value="{{ $c }}" @selected($filtros['ciclo'] === $c)>{{ $c }}</option>@endforeach
                </select></div>
            <div class="col-md-1 d-flex gap-1"><button class="btn btn-primary" aria-label="Ver horario"><i class="bi bi-funnel"></i></button><a href="{{ route('horarios.index') }}" class="btn btn-outline-secondary" aria-label="Limpiar filtros"><i class="bi bi-x-lg"></i></a></div>
        </form>
    </div>
    <div class="card-body p-0">
        @if (! $hayFiltro)
            <p class="text-muted p-3 mb-0"><i class="bi bi-info-circle me-1" aria-hidden="true"></i>Elija un docente, un aula o un programa y ciclo para ver su semana.</p>
        @else
            @include('horarios._semana', ['bloques' => $bloques, 'mostrar' => $filtros['docente_id'] ? 'aula' : 'docente'])
        @endif
    </div>
</div>
@stop
