@props(['field', 'error' => true])
@php($errorKey = Str::camel($field))
<div class="form-field form-check">
    <input type="checkbox" name="{{ $field }}" id="{{ $field }}"
        {{ $attributes->class(['form-check-input', 'is-invalid' => $error && $errors->has($errorKey)]) }}>
    <label class="form-check-label" for="{{ $field }}">{{ $slot }}</label>
    @if ($error)
        @error($errorKey)
            <small class="form-field-error d-block">{{ $message }}</small>
        @enderror
    @endif
</div>
