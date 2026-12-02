@extends('adminlte::page')

@section('title')
    @yield('page_title', 'Inicio') | Académico IESTP-ESPINAR
@stop

@section('content_header')
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
            <p class="text-muted small mb-1">{{ auth()->user()->role->label() }}</p>
            <h1 class="h3 mb-0">@yield('page_heading', 'Panel')</h1>
        </div>
        <div>@yield('page_actions')</div>
    </div>
@stop

@section('content')
    @include('partials.alerts')
    @yield('page_content')
@stop

@section('footer')
    <div class="d-flex justify-content-between flex-wrap gap-2">
        <span>Sistema Académico · IESTP-ESPINAR</span>
        <span class="text-muted"><a href="{{ route('privacidad') }}" class="link-secondary">Aviso de privacidad</a> · Laravel 12 · AdminLTE 4</span>
    </div>
@stop

{{-- Pantalla de carga con el escudo (reemplaza el logo de la plantilla) --}}
@section('preloader')
    <div class="text-center">
        <img src="{{ asset('img/logo-iestp.png') }}" alt="IESTP Espinar" height="76" class="mb-3">
        <div class="spinner-border spinner-border-sm text-primary" role="status"><span class="visually-hidden">Cargando…</span></div>
    </div>
@stop
