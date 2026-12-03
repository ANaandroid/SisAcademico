{{-- RA-04: recuperación (aparece cuando el acta regular está aprobada y hay estudiantes con derecho). --}}
@if ($elegibles->isNotEmpty())
<div class="card shadow-sm mb-3">
    <div class="card-header bg-body"><h2 class="h6 mb-0"><i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>Evaluación de recuperación</h2></div>
    <div class="card-body small text-muted pb-0">Tienen derecho los desaprobados del acta regular con nota final de {{ $rango[0] }} a {{ $rango[1] }} (los DPI no).
        Deje vacío a quien no se presentó. La nota de recuperación reemplaza a la del acta regular en el Sistema de Matrículas.</div>
    <form method="POST" action="{{ route('recuperacion.guardar', $asignacion) }}" novalidate>
        @csrf @method('PUT')
        <div class="card-body p-0 table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-cabecera"><tr><th>Estudiante</th><th class="text-center">Nota del acta regular</th><th class="text-center" style="width: 12rem">Nota de recuperación</th></tr></thead>
                <tbody>
                @foreach ($elegibles as $id => $f)
                    @php $valor = old("notas.$id", $notasRecuperacion[$id] ?? ''); @endphp
                    <tr>
                        <td>{{ $f['apellidos'] }}, {{ $f['nombres'] }} <span class="text-muted small">· {{ $f['dni'] }}</span></td>
                        <td class="text-center text-danger fw-semibold">{{ str_pad((string) $f['nota'], 2, '0', STR_PAD_LEFT) }}</td>
                        <td class="text-center">
                            @if ($recuperacionAbierta)
                                <input type="number" name="notas[{{ $id }}]" value="{{ $valor }}" min="0" max="20" step="1" inputmode="numeric" aria-label="Recuperación de {{ $f['apellidos'] }}, {{ $f['nombres'] }}"
                                    @class(['form-control form-control-sm text-center mx-auto', 'is-invalid' => $errors->has("notas.$id")]) style="max-width: 5rem">
                            @else
                                {{ $valor === '' ? '—' : str_pad((string) $valor, 2, '0', STR_PAD_LEFT) }}
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if ($recuperacionAbierta)
        <div class="card-footer bg-body d-flex flex-wrap gap-2">
            <button class="btn btn-outline-primary" data-cargando="Guardando…"><i class="bi bi-save"></i> Guardar recuperación</button>
            <button class="btn btn-primary" form="cerrar-recuperacion"><i class="bi bi-file-earmark-check"></i> Cerrar recuperación y generar el acta</button>
            <span class="small text-muted align-self-center">Guarde antes de cerrar.</span>
        </div>
        @endif
    </form>
    @if ($recuperacionAbierta)
        <form id="cerrar-recuperacion" method="POST" action="{{ route('recuperacion.cerrar', $asignacion) }}" onsubmit="return confirm('¿Cerrar la recuperación y generar el acta?')">@csrf</form>
    @endif
</div>
@endif
