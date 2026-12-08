@props([
    'status',
    'icon' => null,
])

@php
    $tone = match ($status) {
        'Hadir', 'Sudah Diabsen' => 'hadir',
        'Sakit' => 'sakit',
        'Izin' => 'izin',
        'Dispen' => 'dispen',
        'Alpha', 'Belum Diabsen' => 'alpha',
        default => 'secondary',
    };

    $fallbackIcon = match ($status) {
        'Sudah Diabsen' => 'fa-solid fa-check',
        'Belum Diabsen' => 'fa-solid fa-clock',
        default => null,
    };

    $iconClass = $icon ?? $fallbackIcon;
@endphp

<span {{ $attributes->merge(['class' => "badge-status badge-{$tone}"]) }}>
    @if ($iconClass)
        <i class="{{ $iconClass }}" style="font-size: 10px;"></i>
    @endif
    {{ $status }}
</span>
