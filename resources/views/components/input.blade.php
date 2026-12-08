@props([
    'name' => null,
    'id' => null,
    'label' => null,
    'type' => 'text',
    'value' => null,
    'hint' => null,
    'icon' => null,
    'required' => false,
    'srOnlyLabel' => false,
    'variant' => 'default',
    'togglePassword' => false,
])

@php
    $inputId = $id ?? $name;
    $invalid = $name && $errors->has($name);
    $labelClass = $srOnlyLabel
        ? 'visually-hidden'
        : ($variant === 'login' ? 'form-label' : 'form-label small fw-semibold');
    $controlClass = $invalid ? 'form-control is-invalid' : 'form-control';
    $baseAttributes = array_filter([
        'type' => $type,
        'name' => $name,
        'id' => $inputId,
        'value' => $value,
    ], fn ($item) => $item !== null);
@endphp

@if ($variant === 'login')
    <div class="form-group">
        @if ($label)
            <label @if ($inputId) for="{{ $inputId }}" @endif class="{{ $labelClass }}">
                {{ $label }}
            </label>
        @endif
        <div class="input-wrapper">
            @if ($icon)
                <i class="{{ $icon }}" aria-hidden="true"></i>
            @endif
            <input {{ $attributes->merge($baseAttributes) }} @required($required)>
            @if ($togglePassword && $inputId)
                <x-password-toggle :target="$inputId" class="password-toggle" />
            @endif
        </div>
    </div>
@else
    <div class="w-100">
        @if ($label)
            <label @if ($inputId) for="{{ $inputId }}" @endif class="{{ $labelClass }}">
                {{ $label }}
                @if ($required)
                    <span class="text-danger">*</span>
                @endif
            </label>
        @endif

        @if ($togglePassword && $inputId)
            <div class="input-group password-input-group @if ($invalid) is-invalid @endif">
                <input {{ $attributes->merge(array_merge($baseAttributes, ['class' => $controlClass])) }} @required($required)>
                <x-password-toggle :target="$inputId" class="password-toggle" />
            </div>
        @elseif ($icon)
            <div class="input-icon">
                <span class="input-icon-addon">
                    <i class="{{ $icon }} text-muted"></i>
                </span>
                <input {{ $attributes->merge(array_merge($baseAttributes, ['class' => $controlClass])) }} @required($required)>
            </div>
        @else
            <input {{ $attributes->merge(array_merge($baseAttributes, ['class' => $controlClass])) }} @required($required)>
        @endif

        @if ($hint)
            <small class="form-hint">{{ $hint }}</small>
        @endif

        @error($name)
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
@endif
