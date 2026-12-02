@extends('layouts.panel')
@section('page_title', 'Evaluaciones · '.$asignacion->curso->nombre)
@section('page_heading', 'Registro del curso')
@section('page_content')
@include('mis-cursos._cabecera', ['activa' => 'evaluaciones'])
@php $editable = auth()->user()->can('editar', $asignacion); @endphp

<div @class(['alert d-flex gap-2 align-items-center', 'alert-success' => $total === 100, 'alert-warning' => $total !== 100])>
    <i class="bi bi-{{ $total === 100 ? 'check-circle' : 'exclamation-triangle' }}" aria-hidden="true"></i>
    <div>Suma de pesos: <b>{{ $total }} %</b>.
        @if ($total === 100) El promedio se calcula con estas evaluaciones. @else Para calcular el promedio y cerrar las notas los pesos deben sumar 100 % (faltan {{ 100 - $total }} %). @endif</div>
</div>

<div class="card shadow-sm">
    <div class="card-body p-0 table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-cabecera"><tr><th style="width: 3rem" class="text-center">N.º</th><th>Criterio o indicador de evaluación</th><th style="width: 8rem">Peso (%)</th><th style="width: 11rem">Fecha (opcional)</th>@if ($editable)<th class="text-end" style="width: 8rem">Acciones</th>@endif</tr></thead>
            <tbody>
            @forelse ($asignacion->evaluaciones as $i => $e)
                <tr>
                    <td class="text-center">{{ $i + 1 }}</td>
                    @if ($editable)
                        <td><label class="visually-hidden" for="nombre-{{ $e->id }}">Nombre</label><input id="nombre-{{ $e->id }}" form="ev-{{ $e->id }}" name="nombre" value="{{ $e->nombre }}" class="form-control form-control-sm" maxlength="100" required></td>
                        <td><label class="visually-hidden" for="peso-{{ $e->id }}">Peso</label><input id="peso-{{ $e->id }}" form="ev-{{ $e->id }}" name="peso" type="number" min="1" max="100" value="{{ $e->peso }}" class="form-control form-control-sm" required></td>
                        <td><label class="visually-hidden" for="fecha-{{ $e->id }}">Fecha</label><input id="fecha-{{ $e->id }}" form="ev-{{ $e->id }}" name="fecha" type="date" value="{{ $e->fecha?->format('Y-m-d') }}" class="form-control form-control-sm"></td>
                        <td class="text-end text-nowrap">
                            <form id="ev-{{ $e->id }}" method="POST" action="{{ route('evaluaciones.update', $e) }}" class="d-inline">@csrf @method('PUT')
                                <button class="btn btn-sm btn-outline-primary" aria-label="Guardar {{ $e->nombre }}"><i class="bi bi-save"></i></button></form>
                            <form method="POST" action="{{ route('evaluaciones.destroy', $e) }}" class="d-inline" onsubmit="return confirm('¿Eliminar «{{ e($e->nombre) }}»? También se borran sus notas.')">@csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger" aria-label="Eliminar {{ $e->nombre }}"><i class="bi bi-trash"></i></button></form>
                        </td>
                    @else
                        <td>{{ $e->nombre }}</td><td>{{ $e->peso }} %</td><td>{{ $e->fecha?->format('d/m/Y') ?? '—' }}</td>
                    @endif
                </tr>
            @empty
                <tr class="fila-vacia"><td colspan="{{ $editable ? 5 : 4 }}" class="text-center"><i class="bi bi-list-check" aria-hidden="true"></i>Todavía no hay evaluaciones.
                    @if ($editable)
                        <form method="POST" action="{{ route('evaluaciones.plantilla', $asignacion) }}" class="mt-2">@csrf
                            <button class="btn btn-sm btn-outline-primary"><i class="bi bi-magic"></i> Usar plantilla: {{ collect($plantilla)->map(fn ($p) => $p[0].' '.$p[1].' %')->implode(' · ') }}</button></form>
                    @endif
                </td></tr>
            @endforelse
            </tbody>
            @if ($editable && $asignacion->evaluaciones->count() < \App\Services\Academico\EvaluacionService::MAXIMO)
            <tfoot><tr class="table-light">
                <td class="text-center"><i class="bi bi-plus-lg" aria-hidden="true"></i></td>
                <td><label class="visually-hidden" for="nombre">Nueva evaluación</label><input id="nombre" form="ev-nueva" name="nombre" value="{{ old('nombre') }}" class="form-control form-control-sm" maxlength="100" placeholder="p. ej. Práctica calificada 1" required></td>
                <td><label class="visually-hidden" for="peso">Peso</label><input id="peso" form="ev-nueva" name="peso" type="number" min="1" max="100" value="{{ old('peso', max(1, 100 - $total)) }}" class="form-control form-control-sm" required></td>
                <td><label class="visually-hidden" for="fecha">Fecha</label><input id="fecha" form="ev-nueva" name="fecha" type="date" value="{{ old('fecha') }}" class="form-control form-control-sm"></td>
                <td class="text-end"><form id="ev-nueva" method="POST" action="{{ route('evaluaciones.store', $asignacion) }}">@csrf
                    <button class="btn btn-sm btn-primary text-nowrap"><i class="bi bi-plus-lg"></i> Agregar</button></form></td>
            </tr></tfoot>
            @endif
        </table>
    </div>
</div>
@stop
