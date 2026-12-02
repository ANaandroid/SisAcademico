@extends('layouts.panel')
@section('page_title', 'Matriculados')
@section('page_heading', 'Matriculados por curso')
@section('page_actions')<a href="{{ route('matriculados.create') }}" class="btn btn-outline-primary"><i class="bi bi-journal-plus"></i> Matrícula local</a>@stop
@section('page_content')
@if (! $periodo)
    <div class="alert alert-info">Todavía no hay períodos. <a href="{{ route('integracion.index') }}">Sincronice con el Sistema de Matrículas</a> o registre un período local.</div>
@else
<form method="GET" class="card shadow-sm mb-3"><div class="card-body row g-2 align-items-end">
    <div class="col-md-3"><label for="periodo_id" class="form-label">Período</label>
        <select id="periodo_id" name="periodo_id" class="form-select" onchange="this.form.submit()">
            @foreach ($periodos as $p)<option value="{{ $p->id }}" @selected($p->is($periodo))>{{ $p->nombre }} · {{ $p->estado->label() }}</option>@endforeach
        </select></div>
    <div class="col-md-7"><label for="curso_id" class="form-label">Curso</label>
        <select id="curso_id" name="curso_id" class="form-select" onchange="this.form.submit()"><option value="">Seleccione un curso…</option>
            @foreach ($cursos->groupBy('programa.nombre') as $programa => $grupo)
                <optgroup label="{{ $programa }}">
                    @foreach ($grupo as $c)<option value="{{ $c->id }}" @selected($c->is($curso))>Ciclo {{ $c->ciclo }} · {{ $c->nombre }} ({{ $c->matriculados_count }})</option>@endforeach
                </optgroup>
            @endforeach
        </select></div>
    <div class="col-md-2"><button class="btn btn-primary w-100"><i class="bi bi-search"></i> Ver</button></div>
</div></form>

@if ($curso)
<div class="card shadow-sm">
    <div class="card-header bg-body d-flex justify-content-between"><h2 class="h6 mb-0">{{ $curso->nombre }} · {{ $periodo->nombre }}</h2><span class="small text-muted">Vigentes: {{ $lista->where('vigente', true)->count() }}</span></div>
    <div class="card-body p-0 table-responsive">
        <table class="table table-striped align-middle mb-0">
            <thead class="table-cabecera"><tr><th>#</th><th>DNI</th><th>Apellidos y nombres</th><th>Tipo</th><th>Situación</th><th>Origen</th><th class="text-end"></th></tr></thead>
            <tbody>
            @foreach ($lista as $i => $m)
                <tr @class(['text-muted' => ! $m->vigente])>
                    <td>{{ $i + 1 }}</td><td>{{ $m->estudiante->dni }}</td>
                    <td><a href="{{ route('estudiantes.show', $m->estudiante) }}">{{ $m->estudiante->nombreCompleto() }}</a></td>
                    <td>{{ $m->tipo->label() }}</td>
                    <td>@if ($m->vigente)<span class="badge text-bg-success">Vigente</span>@else<span class="badge text-bg-warning" title="Ya no figura en el Sistema de Matrículas">No vigente</span>@endif</td>
                    <td><x-origen :modelo="$m" /></td>
                    <td class="text-end">
                        @if ($m->origen === \App\Enums\OrigenDato::LOCAL)
                            <form method="POST" action="{{ route('matriculados.destroy', $m) }}" onsubmit="return confirm('¿Retirar a este estudiante del curso?')">@csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger" aria-label="Retirar a {{ $m->estudiante->nombreCompleto() }}"><i class="bi bi-x-lg"></i></button></form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@elseif ($cursos->isEmpty())
    <div class="alert alert-light border">El período {{ $periodo->nombre }} no tiene matriculados.</div>
@endif
@endif
@stop
