@extends('layouts.panel')
@section('page_title', 'Asistencia · '.$asignacion->curso->nombre)
@section('page_heading', 'Registro del curso')
@section('page_content')
@include('mis-cursos._cabecera', ['activa' => 'asistencia'])
@php $editable = auth()->user()->can('editar', $asignacion); @endphp

<div class="row g-3">
    <div class="col-xl-7">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-body d-flex align-items-center"><h2 class="h6 mb-0 flex-grow-1">Resumen por estudiante</h2>
                <span class="small text-muted">DPI: más del {{ $maximo }} % de faltas (las justificadas no cuentan)</span></div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-cabecera"><tr><th>Estudiante</th>
                        @foreach (\App\Enums\EstadoAsistencia::cases() as $e)<th class="text-center" title="{{ $e->label() }}">{{ $e->sigla() }}</th>@endforeach
                        <th style="width: 30%">Inasistencia</th></tr></thead>
                    <tbody>
                    @forelse ($estudiantes as $m)
                        @php $r = $resumen[$m->id]; @endphp
                        <tr>
                            <td class="text-nowrap">{{ $m->estudiante->nombreCompleto() }}</td>
                            @foreach (\App\Enums\EstadoAsistencia::cases() as $e)<td class="text-center">{{ $r[$e->value] ?: '·' }}</td>@endforeach
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="progress flex-grow-1" style="height: .5rem" role="progressbar" aria-label="Inasistencia de {{ $m->estudiante->nombreCompleto() }}" aria-valuenow="{{ $r['porcentaje'] }}" aria-valuemin="0" aria-valuemax="100">
                                        <div @class(['progress-bar', 'bg-danger' => $r['dpi'], 'bg-warning' => ! $r['dpi'] && $r['porcentaje'] >= $maximo * 0.66, 'bg-success' => $r['porcentaje'] < $maximo * 0.66]) style="width: {{ min(100, $r['porcentaje']) }}%"></div></div>
                                    <span class="small text-nowrap">{{ str_replace('.', ',', $r['porcentaje']) }} %</span>
                                    @if ($r['dpi'])<span class="badge text-bg-danger" title="Desaprobado por inasistencia">DPI</span>@endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <x-vacio columnas="6" icono="people" texto="El curso todavía no tiene estudiantes." />
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-body d-flex align-items-center"><h2 class="h6 mb-0 flex-grow-1">Sesiones ({{ $sesiones->count() }})</h2>
                @if ($editable && $estudiantes->isNotEmpty())<a href="{{ route('asistencia.create', $asignacion) }}" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg"></i> Tomar asistencia</a>@endif</div>
            <ul class="list-group list-group-flush">
                @forelse ($sesiones as $s)
                    <li class="list-group-item d-flex align-items-center gap-2">
                        <div class="flex-grow-1"><div class="fw-semibold">{{ $s->fecha->translatedFormat('D d/m/Y') }}</div>
                            <div class="small text-muted">{{ $s->tema ?: 'Sin tema' }} · {{ $s->faltas_count }} falta(s){{ $s->tardanzas_count ? ' · '.$s->tardanzas_count.' tardanza(s)' : '' }}</div></div>
                        @if ($editable)
                            <a href="{{ route('asistencia.edit', $s) }}" class="btn btn-sm btn-outline-primary" aria-label="Editar la sesión del {{ $s->fecha->format('d/m/Y') }}"><i class="bi bi-pencil"></i></a>
                            <form method="POST" action="{{ route('asistencia.destroy', $s) }}" onsubmit="return confirm('¿Eliminar la sesión del {{ $s->fecha->format('d/m/Y') }} y su asistencia?')">@csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger" aria-label="Eliminar la sesión del {{ $s->fecha->format('d/m/Y') }}"><i class="bi bi-trash"></i></button></form>
                        @endif
                    </li>
                @empty
                    <li class="list-group-item text-muted">Todavía no hay sesiones registradas.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@stop
