@extends('layouts.panel')
@section('page_title', 'Sincronizar con Matrícula')
@section('page_heading', 'Sincronizar con el Sistema de Matrículas')
@section('page_actions')
    @if ($configurado)
        <form method="POST" action="{{ route('integracion.sincronizar') }}">
            @csrf<button class="btn btn-primary" data-cargando="Sincronizando…"><i class="bi bi-arrow-repeat"></i> Sincronizar ahora</button>
        </form>
    @endif
@stop

@section('page_content')
<div class="row g-3 mb-3">
    <div class="col-lg-5">
        <div class="card shadow-sm h-100"><div class="card-body">
            <h2 class="h6 text-muted">Conexión</h2>
            @if ($configurado)
                <p class="mb-1"><span class="badge text-bg-success"><i class="bi bi-plug"></i> Configurada</span></p>
                <p class="small text-muted mb-0 text-break">{{ $url }}</p>
            @else
                <p class="mb-1"><span class="badge text-bg-warning"><i class="bi bi-plug"></i> Sin configurar</span></p>
                <p class="small mb-0">Pida al administrador del Sistema de Matrículas un token (<code>php artisan integracion:token</code>) y colóquelo en el <code>.env</code> de este sistema como <code>MATRICULA_API_TOKEN</code>, junto con <code>MATRICULA_API_URL</code>.</p>
            @endif
        </div></div>
    </div>
    <div class="col-lg-7">
        <div class="card shadow-sm h-100"><div class="card-body small">
            <h2 class="h6 text-muted">Qué se importa</h2>
            <ul class="mb-1">
                <li>Programas de estudio, períodos y cursos (plan de estudios).</li>
                <li>Estudiantes con <b>matrícula confirmada</b> en el período activo y los cursos que llevan (sin correo ni teléfono).</li>
            </ul>
            <p class="mb-0 text-muted">Se ejecuta sola todos los días a las 05:30. Lo importado aquí es de solo lectura: se corrige en el Sistema de Matrículas y se vuelve a sincronizar. Quien deja de figurar como matriculado queda «no vigente», sin borrar su asistencia ni sus notas.</p>
        </div></div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-body"><h2 class="h6 mb-0">Historial</h2></div>
    <div class="card-body p-0 table-responsive">
        <table class="table table-striped align-middle mb-0 small">
            <thead class="table-cabecera"><tr><th>Fecha</th><th>Por</th><th>Resultado</th><th>Detalle</th></tr></thead>
            <tbody>
            @forelse ($historial as $s)
                <tr>
                    <td class="text-nowrap">{{ $s->iniciada_en->format('d/m/Y H:i') }}</td>
                    <td>{{ $s->user?->name ?? 'Programada' }}</td>
                    <td><span class="badge text-bg-{{ $s->estado === 'ok' ? 'success' : 'danger' }}">{{ $s->estado === 'ok' ? 'Correcta' : 'Error' }}</span></td>
                    <td>{{ $s->estado === 'ok' ? app(\App\Services\Integracion\SincronizacionService::class)->texto($s->resumen ?? []) : $s->error }}</td>
                </tr>
            @empty
                <x-vacio columnas="4" icono="arrow-repeat" texto="Todavía no se ha sincronizado." />
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@stop
