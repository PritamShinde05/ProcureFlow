@props(['status'])

@php
    $label = is_object($status) && method_exists($status, 'label') ? $status->label() : (string) $status;
    $classes = is_object($status) && method_exists($status, 'badgeClasses')
        ? $status->badgeClasses()
        : 'bg-slate-100 text-slate-700 border-slate-300';
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center px-2 py-0.5 rounded text-xs font-medium border {$classes}"]) }}>
    {{ $label }}
</span>
