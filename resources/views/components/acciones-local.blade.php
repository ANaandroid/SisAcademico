{{-- Editar y eliminar solo para registros locales; los de Matrícula se corrigen allá. --}}
@props(['modelo', 'editar', 'eliminar', 'nombre'])
@if ($modelo->esDeMatricula())
    <span class="text-muted small" title="Se corrige en el Sistema de Matrículas"><i class="bi bi-lock" aria-hidden="true"></i> Solo lectura</span>
@else
    <a href="{{ $editar }}" class="btn btn-sm btn-outline-primary" aria-label="Editar {{ $nombre }}"><i class="bi bi-pencil"></i></a>
    <form method="POST" action="{{ $eliminar }}" class="d-inline" onsubmit="return confirm('¿Eliminar {{ e($nombre) }}?')">
        @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" aria-label="Eliminar {{ $nombre }}"><i class="bi bi-trash"></i></button>
    </form>
@endif
