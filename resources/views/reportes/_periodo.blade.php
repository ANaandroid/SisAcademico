<div class="col-md-2"><label for="periodo_id" class="visually-hidden">Período</label>
    <select id="periodo_id" name="periodo_id" class="form-select">
        @foreach ($periodos as $p)<option value="{{ $p->id }}" @selected($p->is($periodo))>{{ $p->nombre }}{{ $p->estaActivo() ? ' (activo)' : '' }}</option>@endforeach
    </select></div>
