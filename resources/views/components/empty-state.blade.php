@props([
    'icon' => 'fa-regular fa-folder-open',
    'title' => null,
    'colspan' => null,
])

@if ($colspan)
    <tr>
        <td colspan="{{ $colspan }}" class="py-5 text-center text-secondary">
            <div class="empty">
                <div class="empty-icon text-muted mb-3" style="font-size: 38px;">
                    <i class="{{ $icon }}"></i>
                </div>
                @if ($title)
                    <p class="empty-title fw-bold fs-3 text-dark">{{ $title }}</p>
                @endif
                <p class="empty-subtitle text-secondary small mb-0">{{ $slot }}</p>
            </div>
        </td>
    </tr>
@else
    <div {{ $attributes->merge(['class' => 'py-5 text-center text-secondary']) }}>
        <div class="empty">
            <div class="empty-icon text-muted mb-3" style="font-size: 38px;">
                <i class="{{ $icon }}"></i>
            </div>
            @if ($title)
                <p class="empty-title fw-bold fs-3 text-dark">{{ $title }}</p>
            @endif
            <p class="empty-subtitle text-secondary small mb-0">{{ $slot }}</p>
        </div>
    </div>
@endif
