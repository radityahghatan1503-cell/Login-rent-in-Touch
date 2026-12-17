@props(['s', 'label' => null])
<span class="status s-{{ $s }}">{{ $label ?? ucfirst($s) }}</span>
