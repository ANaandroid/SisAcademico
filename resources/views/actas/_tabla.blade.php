{{-- Actas de un curso ($actas con revisor). --}}
<div class="table-responsive">
<table class="table table-sm align-middle mb-0">
    <thead class="table-cabecera"><tr><th>Código</th><th>Tipo</th><th>Estado</th><th>Generada</th><th>Revisión</th><th class="text-end">PDF</th></tr></thead>
    <tbody>
    @forelse ($actas as $a)
        <tr>
            <td class="fw-semibold text-nowrap">{{ $a->codigo }}</td><td>{{ $a->tipo->label() }}</td>
            <td><x-badge :estado="$a->estado" />
                @if ($a->enviada_en)<div class="small text-muted">{{ $a->enviada_en->format('d/m/Y H:i') }}</div>@endif
                @if ($a->ultimo_error && $a->estado !== \App\Enums\EstadoActa::ENVIADA)<div class="small text-danger"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i> Envío pendiente</div>@endif</td>
            <td class="small">{{ $a->created_at->format('d/m/Y H:i') }}</td>
            <td class="small">@if ($a->revisor){{ $a->revisor->name }}, {{ $a->revisada_en->format('d/m/Y') }}@else — @endif
                @if ($a->observacion)<div class="text-danger-emphasis"><i class="bi bi-chat-left-text" aria-hidden="true"></i> {{ $a->observacion }}</div>@endif
                @if ($a->motivo)<div class="text-muted">Motivo: {{ $a->motivo }}</div>@endif</td>
            <td class="text-end"><a href="{{ route('actas.pdf', $a) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-danger" aria-label="PDF del acta {{ $a->codigo }}"><i class="bi bi-file-earmark-pdf"></i></a></td>
        </tr>
    @empty
        <x-vacio columnas="6" icono="file-earmark-check" texto="Todavía no hay actas de este curso." />
    @endforelse
    </tbody>
</table>
</div>
