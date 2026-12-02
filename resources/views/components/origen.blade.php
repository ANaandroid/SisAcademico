{{-- Indica si el registro viene del Sistema de Matrículas (solo lectura) o se registró aquí. --}}
@props(['modelo'])
@if ($modelo->origen === \App\Enums\OrigenDato::MATRICULA)
    <span class="badge text-bg-info" title="Importado del Sistema de Matrículas{{ $modelo->sincronizado_en ? ' el '.$modelo->sincronizado_en->format('d/m/Y H:i') : '' }}"><i class="bi bi-cloud-check" aria-hidden="true"></i> Matrícula</span>
@else
    <span class="badge text-bg-secondary" title="Registrado en este sistema"><i class="bi bi-pencil-square" aria-hidden="true"></i> Local</span>
@endif
