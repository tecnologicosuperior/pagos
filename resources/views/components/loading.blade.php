@props(['color' => 'primary', 'noDelay' => false])
<div {!! !$noDelay ? 'wire:loading.delay' : 'wire:loading' !!} {{ $attributes->merge(['class' => 'text-center']) }}>
    <div class="spinner-border text-{{ $color }}" role="status"
    @if (Str::contains($color, ['#', 'rgb'])) style="color: {{ $color }}"@endif>
        <span class="visually-hidden sr-only">Cargando...</span>
    </div>
</div>