@props([
    'label',
    'value',
    'tone' => null,
    'icon' => null,
    'iconColor' => 'var(--app-purple)',
    'valueColor' => null,
    'hint' => null,
])

@php
    $toneClass = $tone ? 'stat-'.$tone : null;
@endphp

@if ($tone)
    <div {{ $attributes->merge(['class' => "stat-card {$toneClass} h-100 shadow-sm"]) }}>
        <div class="stat-value text-dark">{{ $value }}</div>
        <div class="stat-label">{{ $label }}</div>
        @if ($hint)
            <div class="small text-secondary mt-1">{{ $hint }}</div>
        @endif
    </div>
@else
    <div {{ $attributes->merge(['class' => 'card h-100 border-0 shadow-sm']) }}>
        <div class="card-body p-3 p-md-4">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="text-secondary small fw-medium">{{ $label }}</span>
                @if ($icon)
                    <i class="{{ $icon }}" style="color: {{ $iconColor }}; font-size: 20px;" aria-hidden="true"></i>
                @endif
            </div>
            <div class="fw-extrabold" style="font-size: 34px; line-height: 1; color: {{ $valueColor ?? '#0f172a' }};">
                {{ $value }}
            </div>
            @if ($hint)
                <div class="small text-secondary mt-1">{{ $hint }}</div>
            @endif
            {{ $slot }}
        </div>
    </div>
@endif
