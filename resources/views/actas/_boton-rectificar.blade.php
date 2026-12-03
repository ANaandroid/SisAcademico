@if (in_array($a->estado, [\App\Enums\EstadoActa::APROBADA, \App\Enums\EstadoActa::ENVIADA], true))
    <a href="{{ route('actas.rectificar', $a->asignacion) }}" class="btn btn-sm btn-outline-secondary" title="Emitir un acta rectificatoria del curso"><i class="bi bi-pencil-square"></i> Rectificar</a>
@endif
