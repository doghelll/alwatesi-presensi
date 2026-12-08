@props([
    'status',
    'active' => false,
])

<button
    type="button"
    {{ $attributes->merge([
        'class' => 'btn-status-pill'.($active ? ' active-'.strtolower($status) : ''),
    ]) }}
>
    {{ $slot->isEmpty() ? $status : $slot }}
</button>
