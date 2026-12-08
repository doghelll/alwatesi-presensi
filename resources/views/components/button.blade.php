@props([
    'variant' => 'primary',
    'size' => null,
    'href' => null,
    'icon' => null,
    'type' => 'button',
    'pill' => false,
])

@php
    $variantClass = match ($variant) {
        'primary' => 'btn btn-primary',
        'outline-purple' => 'btn btn-outline-purple',
        'outline-secondary' => 'btn btn-outline-secondary',
        'outline-danger' => 'btn btn-outline-danger',
        'outline-danger-soft' => 'btn btn-outline-danger-soft',
        'outline-success' => 'btn btn-outline-success',
        'success' => 'btn btn-success',
        'link' => 'btn btn-link',
        'export-pdf' => 'btn btn-export-pdf',
        'export-xls' => 'btn btn-export-xls',
        default => 'btn btn-'.$variant,
    };

    $classes = collect([
        $variantClass,
        $size ? 'btn-'.$size : null,
        $pill ? 'rounded-pill' : null,
    ])->filter()->implode(' ');
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)
            <i class="{{ $icon }} me-1"></i>
        @endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)
            <i class="{{ $icon }} me-1"></i>
        @endif
        {{ $slot }}
    </button>
@endif
