{{-- Tarjetas de los cursos del docente ($asignaciones con curso.programa, horarios, silabo, periodo y matriculados_count). --}}
<div class="row g-3">
    @forelse ($asignaciones as $a)
        <div class="col-md-6 col-xl-4">
            <div class="card shadow-sm h-100 card-elevable">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div><div class="small text-muted">Ciclo {{ $a->curso->ciclo }} · sección {{ $a->seccion }}</div>
                            <h2 class="h6 fw-semibold mb-1">{{ $a->curso->nombre }}</h2></div>
                        <x-badge :estado="$a->estado" />
                    </div>
                    <div class="small text-muted mb-2">{{ $a->curso->programa->nombre }}</div>
                    <ul class="list-unstyled small mb-0">
                        <li><i class="bi bi-people me-1" aria-hidden="true"></i>{{ $a->matriculados_count }} estudiante(s)</li>
                        <li><i class="bi bi-clock me-1" aria-hidden="true"></i>{{ $a->horarios->isEmpty() ? 'Sin horario' : $a->horarios->map(fn ($h) => $h->nombreDia().' '.$h->hora_inicio.'–'.$h->hora_fin.' ('.$h->aula.')')->implode(' · ') }}</li>
                        <li><i class="bi bi-file-earmark-pdf me-1" aria-hidden="true"></i>Sílabo: {{ $a->silabo?->estado->label() ?? 'sin subir' }}</li>
                    </ul>
                </div>
                <div class="card-footer bg-body"><a href="{{ route('mis-cursos.show', $a) }}" class="btn btn-sm btn-primary stretched-link"><i class="bi bi-journal-text"></i> Abrir registro</a></div>
            </div>
        </div>
    @empty
        <div class="col-12"><div class="alert alert-light border mb-0"><i class="bi bi-info-circle me-1" aria-hidden="true"></i>No tiene cursos asignados{{ $periodo ? ' en '.$periodo->nombre : '' }}. La Unidad Académica le asignará sus cursos.</div></div>
    @endforelse
</div>
