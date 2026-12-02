@extends('layouts.panel')
@section('page_title', 'Auditoría')
@section('page_heading', 'Registro de auditoría (RNF-08)')

@section('page_content')
<div class="card shadow-sm"><div class="card-body p-0 table-responsive">
    <table class="table table-sm table-striped mb-0">
        <thead class="table-cabecera"><tr><th>Fecha</th><th>Usuario</th><th>Acción</th><th>Entidad</th><th>Detalle</th></tr></thead>
        <tbody>
        @forelse ($registros as $r)
            <tr><td class="small text-nowrap">{{ \Illuminate\Support\Carbon::parse($r->created_at)->format('d/m/Y H:i') }}</td><td>{{ $r->user?->name ?? 'Sistema' }}</td>
                <td><code>{{ $r->accion }}</code></td><td>{{ $r->entidad }} #{{ $r->entidad_id }}</td><td class="small">{{ $r->detalle }}</td></tr>
        @empty
            <x-vacio columnas="5" icono="shield-check" texto="Sin registros." />
        @endforelse
        </tbody>
    </table>
</div><div class="card-footer bg-body">{{ $registros->links() }}</div></div>
@stop
