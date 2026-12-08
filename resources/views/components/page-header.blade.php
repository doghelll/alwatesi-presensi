@props([
    'title',
    'subtitle' => null,
])

<div {{ $attributes->merge(['class' => 'd-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4']) }}>
    <div>
        <h1 class="page-title fw-extrabold mb-1">{{ $title }}</h1>
        @if ($subtitle)
            <p class="text-secondary small mb-0">{{ $subtitle }}</p>
        @endif
        {{ $intro ?? '' }}
    </div>

    @isset($actions)
        <div class="d-flex align-items-center gap-2">
            {{ $actions }}
        </div>
    @endisset
</div>
