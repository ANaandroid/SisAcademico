@extends('layouts.panel')
@section('page_title', 'Actas')
@section('page_heading', 'Actas de evaluación')
@section('page_content')
<div class="card shadow-sm">
    <div class="card-header bg-body">
        <form method="GET" class="row g-2">
            <div class="col-md-2"><label for="periodo_id" class="visually-hidden">Período</label>
                <select id="periodo_id" name="periodo_id" class="form-select">
                    @foreach ($periodos as $p)<option value="{{ $p->id }}" @selected($p->is($periodo))>{{ $p->nombre }}{{ $p->estaActivo() ? ' (activo)' : '' }}</option>@endforeach
                </select></div>
            <div class="col-md-3"><label for="estado" class="visually-hidden">Estado</label>
                <select id="estado" name="estado" class="form-select"><option value="">Todos los estados</option>
                    @foreach (\App\Enums\EstadoActa::options() as $v => $t)<option value="{{ $v }}" @selected($estado?->value === $v)>{{ $t }}</option>@endforeach
                </select></div>
            <div class="col-md-3"><label for="tipo" class="visually-hidden">Tipo</label>
                <select id="tipo" name="tipo" class="form-select"><option value="">Todos los tipos</option>
                    @foreach (\App\Enums\TipoActa::options() as $v => $t)<option value="{{ $v }}" @selected($tipo?->value === $v)>{{ $t }}</option>@endforeach
                </select></div>
            <div class="col-md-2 d-flex gap-2"><button class="btn btn-primary"><i class="bi bi-funnel"></i> Filtrar</button><a href="{{ route('actas.index') }}" class="btn btn-outline-secondary" aria-label="Limpiar filtros"><i class="bi bi-x-lg"></i></a></div>
        </form>
    </div>
    <div class="card-body p-0 table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-cabecera"><tr><th>Acta</th><th>Curso</th><th>Docente</th><th class="text-center">Estudiantes</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
            <tbody>
            @forelse ($actas as $a)
                @php $c = $a->asignacion->curso; @endphp
                <tr>
                    <td><div class="fw-semibold text-nowrap">{{ $a->codigo }}</div><div class="small text-muted">{{ $a->tipo->label() }} · {{ $a->created_at->format('d/m/Y H:i') }}</div></td>
                    <td><a href="{{ route('actas.curso', $a->asignacion) }}">{{ $c->nombre }}</a> <span class="text-muted small">({{ $a->asignacion->seccion }})</span>
                        <div class="small text-muted">{{ $c->programa->nombre }} · ciclo {{ $c->ciclo }}</div></td>
                    <td>{{ $a->asignacion->docente->nombreCompleto() }}</td>
                    <td class="text-center">{{ count($a->notas) }}</td>
                    <td><x-badge :estado="$a->estado" />
                        @if ($a->revisor)<div class="small text-muted">{{ $a->revisor->name }}</div>@endif
                        @if ($a->observacion)<div class="small text-danger-emphasis">{{ $a->observacion }}</div>@endif
                        @if ($a->pendienteDeEnvio() && $a->ultimo_error)<div class="small text-danger" title="{{ $a->ultimo_error }}"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i> {{ \Illuminate\Support\Str::limit($a->ultimo_error, 90) }} ({{ $a->intentos }} intento(s))</div>
                            <div class="small {{ $a->envioDetenido() ? 'text-danger fw-semibold' : 'text-muted' }}">{{ $a->envioDetenido() ? 'Envío automático detenido: use «Reintentar envío».' : ($a->proximo_intento_en ? 'Próximo intento automático: '.$a->proximo_intento_en->format('d/m H:i') : '') }}</div>@endif
                        @if ($a->estado === \App\Enums\EstadoActa::APROBADA && ! $a->esEnviable())<div class="small text-muted">Curso local: no se envía</div>@endif
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('actas.pdf', $a) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-danger" aria-label="PDF del acta {{ $a->codigo }}"><i class="bi bi-file-earmark-pdf"></i></a>
                        @if ($a->estado === \App\Enums\EstadoActa::BORRADOR)
                            <form method="POST" action="{{ route('actas.aprobar', $a) }}" class="d-inline" onsubmit="return confirm('¿Aprobar el acta {{ $a->codigo }}{{ $a->esEnviable() ? ' y enviarla al Sistema de Matrículas' : '' }}?')">@csrf @method('PATCH')
                                <button class="btn btn-sm btn-success" data-cargando="Aprobando…"><i class="bi bi-check-lg"></i> Aprobar</button></form>
                            <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#observar-{{ $a->id }}"><i class="bi bi-chat-left-text"></i> Observar</button>
                            <x-motivo-modal :id="'observar-'.$a->id" :action="route('actas.observar', $a)" :titulo="'Observar el acta '.$a->codigo" boton="Observar" />
                        @elseif ($a->pendienteDeEnvio())
                            <form method="POST" action="{{ route('actas.enviar', $a) }}" class="d-inline">@csrf
                                <button class="btn btn-sm btn-warning" data-cargando="Enviando…"><i class="bi bi-arrow-repeat"></i> Reintentar envío</button></form>
                        @endif
                        @includeIf('actas._boton-rectificar')
                    </td>
                </tr>
            @empty
                <x-vacio columnas="6" icono="file-earmark-check" texto="No hay actas con esos filtros." />
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-body">{{ $actas->links() }}</div>
</div>
@stop
