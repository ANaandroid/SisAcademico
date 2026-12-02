@extends('layouts.panel')
@section('page_title', 'Mis cursos')
@section('page_heading', 'Mis cursos')
@section('page_actions')
    @if ($periodos->count() > 1)
    <form method="GET"><label for="periodo_id" class="visually-hidden">Período</label>
        <select id="periodo_id" name="periodo_id" class="form-select" onchange="this.form.submit()">
            @foreach ($periodos as $p)<option value="{{ $p->id }}" @selected($p->is($periodo))>{{ $p->nombre }}{{ $p->estaActivo() ? ' (activo)' : '' }}</option>@endforeach
        </select></form>
    @endif
@stop
@section('page_content')
@include('mis-cursos._lista')
@stop
