@extends('layouts.panel')
@section('page_title', 'Asistencia · '.$asignacion->curso->nombre)
@section('page_heading', $sesion->exists ? 'Corregir asistencia' : 'Tomar asistencia')
@section('page_content')
@include('mis-cursos._cabecera', ['activa' => 'asistencia'])
<form method="POST" action="{{ $sesion->exists ? route('asistencia.update', $sesion) : route('asistencia.store', $asignacion) }}" class="card shadow-sm" novalidate>
    @csrf @if ($sesion->exists) @method('PUT') @endif
    <div class="card-body row g-3 border-bottom">
        <x-input name="fecha" label="Fecha de la sesión" type="date" :value="$sesion->fecha?->format('Y-m-d')" required
            :min="$asignacion->periodo->fecha_inicio->format('Y-m-d')" :max="(today()->lt($asignacion->periodo->fecha_fin) ? today() : $asignacion->periodo->fecha_fin)->format('Y-m-d')" col="col-md-3" />
        <x-input name="tema" label="Tema (opcional)" :value="$sesion->tema" maxlength="150" col="col-md-9" />
    </div>
    <div class="card-body p-0 table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead class="table-cabecera"><tr><th class="text-center" style="width: 3rem">N.º</th><th>Apellidos y nombres</th>
                <th class="text-center">
                    <span class="me-2">Asistencia</span>
                    <button type="button" class="btn btn-sm btn-light py-0" data-todos="presente">Todos presentes</button>
                </th></tr></thead>
            <tbody>
            @foreach ($estudiantes as $i => $m)
                @php $actual = old("estados.{$m->id}", $estados[$m->id] ?? 'presente'); @endphp
                <tr>
                    <td class="text-center">{{ $i + 1 }}</td><td>{{ $m->estudiante->nombreCompleto() }}</td>
                    <td class="text-center">
                        <div class="btn-group btn-group-sm" role="group" aria-label="Asistencia de {{ $m->estudiante->nombreCompleto() }}">
                            @foreach (\App\Enums\EstadoAsistencia::cases() as $e)
                                <input type="radio" class="btn-check" name="estados[{{ $m->id }}]" id="e{{ $m->id }}-{{ $e->value }}" value="{{ $e->value }}" @checked($actual === $e->value) autocomplete="off">
                                <label class="btn btn-outline-{{ $e->color() }}" for="e{{ $m->id }}-{{ $e->value }}" title="{{ $e->label() }}">{{ $e->sigla() }}<span class="d-none d-lg-inline"> {{ $e->label() }}</span></label>
                            @endforeach
                        </div>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-body d-flex gap-2">
        <button class="btn btn-primary" data-cargando="Guardando…"><i class="bi bi-save"></i> Guardar asistencia</button>
        <a href="{{ route('asistencia.index', $asignacion) }}" class="btn btn-outline-secondary">Cancelar</a>
    </div>
</form>
<script>
    document.querySelector('[data-todos]')?.addEventListener('click', (ev) => {
        document.querySelectorAll('input.btn-check[value="' + ev.currentTarget.dataset.todos + '"]').forEach((r) => { r.checked = true; });
    });
</script>
@stop
