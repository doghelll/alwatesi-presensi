@props([
    'title' => null,
    'subtitle' => null,
    'actions' => null,
    'flush' => false,
])

<div {{ $attributes->merge(['class' => 'card border-0 shadow-sm']) }}>
    @if ($title || $actions || $subtitle)
        <div class="card-header d-flex justify-content-between align-items-center bg-white">
            <div>
                @if ($title)
                    <h3 class="card-title mb-0">{{ $title }}</h3>
                @endif
                @if ($subtitle)
                    <div class="text-secondary small mt-1">{{ $subtitle }}</div>
                @endif
            </div>
            @if ($actions)
                <div class="card-actions">
                    {{ $actions }}
                </div>
            @endif
        </div>
    @endif

    @if ($flush)
        {{ $slot }}
    @else
        <div class="card-body">
            {{ $slot }}
        </div>
    @endif
</div>
