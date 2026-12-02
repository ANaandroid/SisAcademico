{{-- Rejilla semanal: una columna por día con sus bloques. $bloques: Horario con asignacion.curso y asignacion.docente.
     $mostrar: 'docente' (la vista por curso/aula) o 'aula'; $resaltar: id de la asignación que se edita. --}}
@php $porDia = $bloques->groupBy('dia'); @endphp
<div class="table-responsive">
    <table class="table table-bordered tabla-semana mb-0">
        <thead class="table-cabecera"><tr>@foreach (\App\Models\Horario::DIAS as $nombre)<th class="text-center">{{ $nombre }}</th>@endforeach</tr></thead>
        <tbody><tr>
            @foreach (array_keys(\App\Models\Horario::DIAS) as $dia)
                <td class="align-top p-1">
                    @forelse ($porDia->get($dia, collect())->sortBy('hora_inicio') as $b)
                        <div @class(['bloque-horario', 'bloque-actual' => isset($resaltar) && $b->asignacion_id === $resaltar])>
                            <div class="fw-semibold small">{{ $b->hora_inicio }}–{{ $b->hora_fin }}</div>
                            <div class="small">{{ $b->asignacion->curso->nombre }} <span class="text-muted">({{ $b->asignacion->seccion }})</span></div>
                            <div class="small text-muted">
                                @if (($mostrar ?? 'docente') === 'docente'){{ $b->asignacion->docente->nombreCompleto() }} · @endif<i class="bi bi-door-open" aria-hidden="true"></i> {{ $b->aula }}
                            </div>
                        </div>
                    @empty
                        <div class="text-muted small text-center py-2">—</div>
                    @endforelse
                </td>
            @endforeach
        </tr></tbody>
    </table>
</div>
