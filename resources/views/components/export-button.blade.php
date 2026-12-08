@props([
    'type' => 'excel',
    'href' => '#',
    'size' => null,
])

@php
    $isPdf = $type === 'pdf';
    $variantClass = $isPdf ? 'btn-export-pdf' : 'btn-export-xls';
    $iconClass = $isPdf ? 'fa-solid fa-file-pdf' : 'fa-solid fa-file-excel';
    $defaultLabel = $isPdf ? 'Export PDF' : 'Export Excel';
    $sizeClass = $size === 'sm' ? 'btn-sm' : '';
    $classes = trim("btn {$variantClass} {$sizeClass}");
@endphp

<a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
    <i class="{{ $iconClass }} me-2"></i>{{ $slot->isNotEmpty() ? $slot : $defaultLabel }}
</a>
