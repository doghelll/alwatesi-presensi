@props([
    'name' => null,
    'id' => null,
    'label' => null,
    'required' => false,
    'srOnlyLabel' => false,
])

@php
    $selectId = $id ?? $name;
    $invalid = $name && $errors->has($name);
    $labelClass = $srOnlyLabel ? 'visually-hidden' : 'form-label small fw-semibold';
@endphp

<div class="w-100">
    @if ($label)
        <label @if ($selectId) for="{{ $selectId }}" @endif class="{{ $labelClass }}">
            {{ $label }}
            @if ($required)
                <span class="text-danger">*</span>
            @endif
        </label>
    @endif

    <select
        {{ $attributes->merge(array_filter([
            'class' => $invalid ? 'form-select is-invalid' : 'form-select',
            'name' => $name,
            'id' => $selectId,
        ])) }}
        @required($required)
    >
        {{ $slot }}
    </select>

    @error($name)
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
</div>
