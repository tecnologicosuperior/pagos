@props(['label' => false, 'field', 'icon' => false, 'details' => false, 'empty' => false, 'placeholder' => 'Seleccione'])
@php($error = Str::camel($field))
<div class="form-field">
    @if ($label)
        <label class="form-label" id="{{ $field }}-label" for="{{ $field }}">{{ $label }}</label>
    @endif
    <div class="input-group">
        @if ($icon)
            <span class="input-group-text"><iconify-icon icon="{{ $icon }}"></iconify-icon></span>
        @endif
        <select name="{{ $field }}" id="{{ $field }}"
            @if ($label) aria-labelledby="{{ $field }}-label" @else aria-label="{{ $placeholder }}" @endif
            {{ $attributes->class(['form-select', 'is-invalid' => $errors->has($error)]) }}>
            @unless ($empty)
                <option value="">{{ $placeholder }}</option>
            @endunless
            {{ $slot }}
        </select>
        @if ($details)
            <span class="input-group-text">{{ $details }}</span>
        @endif
    </div>
    @error($error)
        <small class="form-field-error">{{ $message }}</small>
    @enderror
</div>
