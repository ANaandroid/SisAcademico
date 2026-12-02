{{-- Fila de tabla sin resultados, con ícono y mensaje (estilo .fila-vacia en public/css/iestp.css). --}}
@props(['columnas', 'icono' => 'inbox', 'texto'])
<tr class="fila-vacia"><td colspan="{{ $columnas }}" class="text-center"><i class="bi bi-{{ $icono }}" aria-hidden="true"></i>{{ $texto }}</td></tr>
