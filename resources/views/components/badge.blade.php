@props([
    'tone' => 'secondary',
])

@php
    $classes = match ($tone) {
        'success', 'aktif', 'hadir' => 'badge bg-green-lt text-green',
        'danger', 'alpha' => 'badge bg-red-lt text-red',
        'warning', 'izin' => 'badge bg-yellow-lt text-yellow',
        'info', 'sakit' => 'badge bg-blue-lt text-blue',
        'teal', 'dispen' => 'badge bg-teal-lt text-teal',
        'purple' => 'badge bg-purple-lt',
        'amber' => 'badge bg-amber-lt text-amber',
        default => 'badge bg-secondary-lt text-secondary',
    };
@endphp

<span {{ $attributes->merge(['class' => $classes.' fw-semibold']) }}>
    {{ $slot }}
</span>
