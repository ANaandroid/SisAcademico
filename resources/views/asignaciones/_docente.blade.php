{{-- Docente (con su carga horaria en el período, RA-07) y sección. --}}
<div class="col-md-9"><label for="docente_id" class="form-label">Docente</label>
    <select id="docente_id" name="docente_id" class="form-select @error('docente_id') is-invalid @enderror" required aria-describedby="ayuda-carga"><option value="">Seleccione…</option>
        @foreach ($docentes as $d)
            @php $horas = $cargas[$d->id] ?? 0; @endphp
            <option value="{{ $d->id }}" @selected((int) old('docente_id', $actual?->docente_id) === $d->id)>{{ $d->nombreCompleto() }} · {{ $horas }}/{{ $maximo }} h{{ $d->especialidad ? ' · '.$d->especialidad : '' }}</option>
        @endforeach
    </select>
    <div id="ayuda-carga" class="form-text">Junto a cada nombre: horas semanales ya asignadas / máximo permitido.</div>
    @error('docente_id')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
<div class="col-md-3"><label for="seccion" class="form-label">Sección</label>
    <select id="seccion" name="seccion" class="form-select @error('seccion') is-invalid @enderror">
        @foreach ($secciones as $s)<option value="{{ $s }}" @selected(old('seccion', $actual?->seccion ?? 'A') === $s)>{{ $s }}</option>@endforeach
    </select>@error('seccion')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
