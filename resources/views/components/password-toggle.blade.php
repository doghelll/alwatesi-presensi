@props([
    'target',
])

<button
    {{ $attributes->merge([
        'type' => 'button',
        'data-password-toggle' => $target,
        'aria-controls' => $target,
        'aria-label' => 'Tampilkan password',
        'aria-pressed' => 'false',
    ]) }}
>
    <i class="fa-regular fa-eye" aria-hidden="true"></i>
</button>
