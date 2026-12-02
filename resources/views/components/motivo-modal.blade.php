@props(['id', 'action', 'titulo', 'boton' => 'Enviar', 'color' => 'danger'])
<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ $action }}" class="modal-content">
            @csrf @method('PATCH')
            <div class="modal-header"><h5 class="modal-title">{{ $titulo }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
            <div class="modal-body">
                <label class="form-label" for="motivo-{{ $id }}">Motivo</label>
                <textarea class="form-control" id="motivo-{{ $id }}" name="motivo" rows="3" maxlength="255" required></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button class="btn btn-{{ $color }}">{{ $boton }}</button>
            </div>
        </form>
    </div>
</div>
