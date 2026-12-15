@props(['label' => false, 'field', 'rows' => '5', 'placeholder' => ''])
@php($error = Str::camel($field))
<div class="form-field">
    @if ($label)
        <label class="form-label" id="{{ $field }}-label" for="{{ $field }}">{{ $label }}</label>
    @endif
    <textarea name="{{ $field }}" id="{{ $field }}" rows="{{ $rows }}" placeholder="{{ $placeholder }}"
        @if ($label) aria-labelledby="{{ $field }}-label" @else aria-label="{{ $placeholder ?: $field }}" @endif
        {{ $attributes->class(['form-control', 'is-invalid' => $errors->has($error)]) }}></textarea>
    @error($error)
        <small class="form-field-error">{{ $message }}</small>
    @enderror
</div>
