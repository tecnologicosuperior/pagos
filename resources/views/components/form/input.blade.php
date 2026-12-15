@props(['label' => false, 'field', 'type' => 'text', 'placeholder' => Str::before($label ?: Str::title(Str::replace('-', ' ', $field)), ':'), 'icon' => false, 'details' => false])
@php($error = Str::camel($field))
<div class="form-field">
    @if ($label)
        <label class="form-label" id="{{ $field }}-label" for="{{ $field }}">{{ $label }}</label>
    @endif
    <div class="input-group">
        @if ($icon)
            <span class="input-group-text"><iconify-icon icon="{{ $icon }}"></iconify-icon></span>
        @endif
        <input type="{{ $type }}" name="{{ $field }}" id="{{ $field }}" placeholder="{{ $placeholder }}"
            @if ($label) aria-labelledby="{{ $field }}-label" @else aria-label="{{ $placeholder }}" @endif
            {{ $attributes->class(['form-control', 'is-invalid' => $errors->has($error)]) }}>
        {{ $slot }}
        @if ($details)
            <span class="input-group-text">{{ $details }}</span>
        @endif
    </div>
    @error($error)
        <small class="form-field-error">{{ $message }}</small>
    @enderror
</div>
