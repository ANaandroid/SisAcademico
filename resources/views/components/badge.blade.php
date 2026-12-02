@props(['estado'])
<span class="badge text-bg-{{ method_exists($estado, 'color') ? $estado->color() : 'secondary' }}">{{ $estado->label() }}</span>
