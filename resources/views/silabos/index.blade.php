@extends('layouts.panel')
@section('page_title', $esDocente ? 'Mis sílabos' : 'Sílabos')
@section('page_heading', $esDocente ? 'Mis sílabos' : 'Sílabos de los cursos')
@section('page_content')
@if ($esDocente)
    <div class="alert alert-light border small"><i class="bi bi-info-circle me-1" aria-hidden="true"></i>
        Suba el sílabo de cada curso en PDF (máximo 10 MB). La Unidad Académica lo aprueba u observa; si lo observa, corríjalo y vuelva a subirlo.</div>
@endif
<div class="card shadow-sm">
    <div class="card-header bg-body">
        <form method="GET" class="row g-2">
            <div class="col-md-3"><label for="periodo_id" class="visually-hidden">Período</label>
                <select id="periodo_id" name="periodo_id" class="form-select">
                    @foreach ($periodos as $p)<option value="{{ $p->id }}" @selected($p->is($periodo))>{{ $p->nombre }}{{ $p->estaActivo() ? ' (activo)' : '' }}</option>@endforeach
                </select></div>
            <div class="col-md-3"><label for="estado" class="visually-hidden">Estado del sílabo</label>
                <select id="estado" name="estado" class="form-select"><option value="">Todos los estados</option>
                    <option value="sin" @selected($estado === 'sin')>Sin sílabo</option>
                    @foreach (\App\Enums\EstadoSilabo::options() as $valor => $texto)<option value="{{ $valor }}" @selected($estado === $valor)>{{ $texto }}</option>@endforeach
                </select></div>
            <div class="col-md-2 d-flex gap-2"><button class="btn btn-primary"><i class="bi bi-funnel"></i> Filtrar</button><a href="{{ route('silabos.index') }}" class="btn btn-outline-secondary" aria-label="Limpiar filtros"><i class="bi bi-x-lg"></i></a></div>
        </form>
    </div>
    <div class="card-body p-0 table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-cabecera"><tr><th>Curso</th>@unless ($esDocente)<th>Docente</th>@endunless<th>Sílabo</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
            <tbody>
            @forelse ($asignaciones as $a)
                @php $s = $a->silabo; @endphp
                <tr>
                    <td><div class="fw-semibold">{{ $a->curso->nombre }} <span class="text-muted small">({{ $a->seccion }})</span></div>
                        <div class="small text-muted">{{ $a->curso->programa->nombre }} · ciclo {{ $a->curso->ciclo }}</div></td>
                    @unless ($esDocente)<td>{{ $a->docente->nombreCompleto() }}</td>@endunless
                    <td class="small">
                        @if ($s)
                            <a href="{{ route('silabos.ver', $s) }}" target="_blank" rel="noopener"><i class="bi bi-file-earmark-pdf text-danger" aria-hidden="true"></i> {{ $s->nombre_original }}</a>
                            <div class="text-muted">{{ $s->tamanoLegible() }} · subido el {{ $s->subido_en->format('d/m/Y H:i') }}</div>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td>
                        @if ($s)
                            <x-badge :estado="$s->estado" />
                            @if ($s->observacion)<div class="small text-danger-emphasis mt-1"><i class="bi bi-chat-left-text" aria-hidden="true"></i> {{ $s->observacion }}</div>@endif
                            @if ($s->revisor)<div class="small text-muted">{{ $s->revisor->name }}, {{ $s->revisado_en->format('d/m/Y') }}</div>@endif
                        @else
                            <span class="badge text-bg-secondary">Sin sílabo</span>
                        @endif
                    </td>
                    <td class="text-end">
                        @if ($esDocente)
                            @if ($periodo->estaActivo() && $s?->estado !== \App\Enums\EstadoSilabo::APROBADO)
                                <form method="POST" action="{{ route('silabos.store', $a) }}" enctype="multipart/form-data" class="d-flex gap-2 justify-content-end">
                                    @csrf
                                    <label for="archivo-{{ $a->id }}" class="visually-hidden">Sílabo de {{ $a->curso->nombre }}</label>
                                    <input type="file" id="archivo-{{ $a->id }}" name="archivo" accept="application/pdf,.pdf" class="form-control form-control-sm" style="max-width: 16rem" required>
                                    <button class="btn btn-sm btn-primary text-nowrap" data-cargando="Subiendo…"><i class="bi bi-upload"></i> {{ $s ? 'Reemplazar' : 'Subir' }}</button>
                                </form>
                            @endif
                        @elseif ($s)
                            @if ($s->estado === \App\Enums\EstadoSilabo::PENDIENTE)
                                <form method="POST" action="{{ route('silabos.aprobar', $s) }}" class="d-inline">@csrf @method('PATCH')
                                    <button class="btn btn-sm btn-success" aria-label="Aprobar el sílabo de {{ $a->curso->nombre }}"><i class="bi bi-check-lg"></i> Aprobar</button></form>
                            @endif
                            @if ($s->estado !== \App\Enums\EstadoSilabo::OBSERVADO)
                                <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#observar-{{ $s->id }}"><i class="bi bi-chat-left-text"></i> Observar</button>
                                <x-motivo-modal :id="'observar-'.$s->id" :action="route('silabos.observar', $s)" :titulo="'Observar el sílabo de '.$a->curso->nombre" boton="Observar" />
                            @endif
                        @endif
                    </td>
                </tr>
            @empty
                <x-vacio :columnas="$esDocente ? 4 : 5" icono="file-earmark-pdf" :texto="$esDocente ? 'No tiene cursos asignados en este período.' : 'No hay asignaciones con ese filtro.'" />
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@stop
