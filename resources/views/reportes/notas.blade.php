@extends('layouts.panel')
@section('page_title', 'Consolidado de notas')
@section('page_heading', 'Consolidado de notas')
@section('page_actions')@if ($periodo && $programa)@include('reportes._descargas')@endif @stop
@section('page_content')
@php $aprob = (int) config('academico.reglas.nota_aprobatoria'); $pad = fn ($n) => $n === null ? '—' : str_pad((string) $n, 2, '0', STR_PAD_LEFT); @endphp
<div class="card shadow-sm">
    <div class="card-header bg-body">
        <form method="GET" class="row g-2">
            @include('reportes._periodo')
            <div class="col-md-5"><label for="programa_id" class="visually-hidden">Programa</label>
                <select id="programa_id" name="programa_id" class="form-select">
                    @foreach ($programas as $p)<option value="{{ $p->id }}" @selected($p->is($programa))>{{ $p->nombre }}</option>@endforeach
                </select></div>
            <div class="col-md-2"><label for="ciclo" class="visually-hidden">Ciclo</label>
                <select id="ciclo" name="ciclo" class="form-select">
                    @foreach (range(1, 6) as $c)<option value="{{ $c }}" @selected($ciclo === $c)>Ciclo {{ $c }}</option>@endforeach
                </select></div>
            <div class="col-md-3 d-flex gap-2"><button class="btn btn-primary"><i class="bi bi-funnel"></i> Ver</button><a href="{{ route('reportes.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Reportes</a></div>
        </form>
    </div>
    @if ($filas === [])
        <div class="card-body"><p class="text-muted text-center mb-0"><i class="bi bi-table me-1" aria-hidden="true"></i>No hay estudiantes matriculados en este programa y ciclo para el período.</p></div>
    @else
    <div class="card-body small text-muted py-2">{{ $resumen['estudiantes'] }} estudiante(s) · {{ $resumen['con_desaprobados'] }} con algún curso desaprobado
        @if ($resumen['cursos_sin_docente']) · <span class="text-warning-emphasis">{{ $resumen['cursos_sin_docente'] }} curso(s) sin docente</span>@endif
        · <span class="badge text-bg-light border">P</span> = nota provisional (el acta aún no está aprobada) · NM = no matriculado en el curso.</div>
    <div class="card-body p-0 table-responsive">
        <table class="table table-sm table-striped align-middle mb-0">
            <thead class="table-cabecera"><tr><th>Estudiante</th>
                @foreach ($cursos as $c)<th class="text-center small" style="min-width: 6rem">{{ $c->nombre }}@unless ($oficiales[$c->id] ?? false) <span class="badge text-bg-light border" title="Provisional">P</span>@endunless</th>@endforeach
                <th class="text-center">Promedio</th><th class="text-center">Desaprob.</th></tr></thead>
            <tbody>
            @foreach ($filas as $f)
                <tr>
                    <td>{{ $f['estudiante'] }} <span class="text-muted small">· {{ $f['dni'] }}</span></td>
                    @foreach ($cursos as $c)
                        @if (! array_key_exists($c->id, $f['notas']))<td class="text-center text-muted small">NM</td>
                        @else @php $n = $f['notas'][$c->id]; @endphp<td @class(['text-center', 'text-danger fw-semibold' => $n !== null && $n < $aprob])>{{ $pad($n) }}</td>@endif
                    @endforeach
                    <td class="text-center fw-semibold">{{ $f['promedio'] === null ? '—' : number_format($f['promedio'], 2, ',', '') }}</td>
                    <td @class(['text-center', 'text-danger fw-semibold' => $f['desaprobados'] > 0])>{{ $f['desaprobados'] }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    @endif
</div>
@stop
