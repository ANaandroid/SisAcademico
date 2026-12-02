@extends('layouts.panel')
@section('page_title', 'Avance del período')
@section('page_heading', 'Avance del período')
@section('page_actions')
    @if ($periodos->isNotEmpty())
    <form method="GET" class="d-flex gap-2"><label for="periodo_id" class="visually-hidden">Período</label>
        <select id="periodo_id" name="periodo_id" class="form-select" onchange="this.form.submit()">
            @foreach ($periodos as $p)<option value="{{ $p->id }}" @selected($p->is($periodo))>{{ $p->nombre }}{{ $p->estaActivo() ? ' (activo)' : '' }}</option>@endforeach
        </select><noscript><button class="btn btn-primary">Ver</button></noscript></form>
    @endif
@stop
@section('page_content')
@if (! $periodo)
    <div class="alert alert-warning">No hay períodos. Sincronice con el Sistema de Matrículas.</div>
@else
@php
    $t = $totales; $pct = fn ($a, $b) => \App\Services\Academico\AvanceService::porcentaje($a, $b);
    $tarjetas = [
        ['Cursos sin docente', $t['sin_docente'], 'person-x', $t['sin_docente'] ? 'warning' : 'success', '#sin-docente', $t['sin_docente'] ? 'Tienen estudiantes y nadie los dicta' : 'Todos los cursos con estudiantes tienen docente'],
        ['Asignaciones sin horario', $t['sin_horario'], 'calendar-x', $t['sin_horario'] ? 'warning' : 'success', route('asignaciones.index', ['periodo_id' => $periodo->id]), 'de '.$t['asignaciones'].' asignaciones'],
        ['Sílabos por revisar', $t['silabo_pendiente'], 'file-earmark-text', $t['silabo_pendiente'] ? 'primary' : 'success', route('silabos.index', ['periodo_id' => $periodo->id, 'estado' => 'pendiente']), $t['silabo_sin'].' sin subir · '.$t['silabo_observado'].' observados'],
        ['Notas sin cerrar', $t['notas_abiertas'], 'journal-x', $t['notas_abiertas'] ? 'secondary' : 'success', '#por-docente', $t['enviadas'].' actas enviadas a Matrícula'],
    ];
@endphp
<div class="row g-3 mb-3">
    @foreach ($tarjetas as [$texto, $valor, $icono, $color, $ruta, $detalle])
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100 card-elevable border-start border-4 border-{{ $color }}"><div class="card-body">
                <div class="d-flex align-items-center gap-2 text-muted small"><i class="bi bi-{{ $icono }} text-{{ $color }}" aria-hidden="true"></i>{{ $texto }}</div>
                <div class="fs-2 fw-semibold">{{ $valor }}</div>
                <a href="{{ $ruta }}" class="small stretched-link text-decoration-none text-body-secondary">{{ $detalle }}</a>
            </div></div>
        </div>
    @endforeach
</div>

<div class="card shadow-sm mb-3"><div class="card-body">
    <h2 class="h6">Progreso de {{ $periodo->nombre }}</h2>
    @foreach ([
        ['Cursos con docente', $t['cursos_con_docente'], $t['cursos_con_docente'] + $t['sin_docente']],
        ['Asignaciones con horario', $t['asignaciones'] - $t['sin_horario'], $t['asignaciones']],
        ['Sílabos aprobados', $t['silabo_aprobado'], $t['asignaciones']],
        ['Notas cerradas', $t['notas_cerradas'], $t['asignaciones']],
    ] as [$texto, $hecho, $total])
        @php $p = $pct($hecho, $total); @endphp
        <div class="row align-items-center g-2 mb-2">
            <div class="col-md-3 small">{{ $texto }}</div>
            <div class="col-md-7"><div class="progress" role="progressbar" aria-label="{{ $texto }}" aria-valuenow="{{ $p }}" aria-valuemin="0" aria-valuemax="100" style="height: .75rem">
                <div class="progress-bar {{ $p === 100 ? 'bg-success' : '' }}" style="width: {{ $p }}%"></div></div></div>
            <div class="col-md-2 small text-md-end">{{ $hecho }} / {{ $total }} ({{ $p }} %)</div>
        </div>
    @endforeach
</div></div>

<div class="row g-3">
    <div class="col-xl-6">
        <div class="card shadow-sm h-100" id="sin-docente">
            <div class="card-header bg-body"><h2 class="h6 mb-0">Cursos con estudiantes y sin docente</h2></div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-cabecera"><tr><th>Curso</th><th class="text-center">Ciclo</th><th class="text-center">Estudiantes</th><th class="text-end"></th></tr></thead>
                    <tbody>
                    @forelse ($sinDocente as $c)
                        <tr>
                            <td><div class="fw-semibold">{{ $c->nombre }}</div><div class="small text-muted">{{ $c->programa->nombre }}</div></td>
                            <td class="text-center">{{ $c->ciclo }}</td><td class="text-center">{{ $c->matriculados_count }}</td>
                            <td class="text-end">@if ($periodo->estaActivo())<a href="{{ route('asignaciones.create', ['programa_id' => $c->programa_id, 'ciclo' => $c->ciclo, 'curso_id' => $c->id]) }}" class="btn btn-sm btn-outline-primary text-nowrap"><i class="bi bi-person-plus"></i> Asignar</a>@endif</td>
                        </tr>
                    @empty
                        <x-vacio columnas="4" icono="check2-circle" texto="Todos los cursos con estudiantes tienen docente." />
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-6">
        <div class="card shadow-sm h-100" id="por-docente">
            <div class="card-header bg-body"><h2 class="h6 mb-0">Avance por docente</h2></div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-cabecera"><tr><th>Docente</th><th class="text-center">Cursos</th><th class="text-center">Horas</th><th class="text-center">Sin horario</th><th class="text-center">Sílabos aprobados</th><th class="text-center">Notas cerradas</th></tr></thead>
                    <tbody>
                    @forelse ($docentes as $d)
                        <tr>
                            <td><a href="{{ route('asignaciones.index', ['periodo_id' => $periodo->id, 'docente_id' => $d['docente']->id]) }}">{{ $d['docente']->nombreCompleto() }}</a></td>
                            <td class="text-center">{{ $d['cursos'] }}</td><td class="text-center">{{ $d['horas'] }}</td>
                            <td class="text-center">@if ($d['sin_horario'])<span class="badge text-bg-warning">{{ $d['sin_horario'] }}</span>@else<i class="bi bi-check-lg text-success" aria-label="Ninguno"></i>@endif</td>
                            <td class="text-center">{{ $d['silabos'] }} / {{ $d['cursos'] }}</td>
                            <td class="text-center">{{ $d['cerradas'] }} / {{ $d['cursos'] }}</td>
                        </tr>
                    @empty
                        <x-vacio columnas="6" icono="person-video3" texto="Todavía no hay cursos asignados en este período." />
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endif
@stop
