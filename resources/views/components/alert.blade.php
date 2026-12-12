@props(['color', 'icon' => null, 'size' => '24'])
<div {{ $attributes->merge(['class' => 'd-flex align-items-center alert alert-'.$color]) }}>
    <div class="me-2">
        @if ($color == 'info' && is_null($icon))
             <iconify-icon icon="mdi:information-outline" class="f-{{ $size }}"></iconify-icon>
        @elseif ($color == 'danger' && is_null($icon))
             <iconify-icon icon="mdi:alert-circle-outline" class="f-{{ $size }}"></iconify-icon>
        @elseif ($color == 'warning' && is_null($icon))
             <iconify-icon icon="mdi:alert-outline" class="f-{{ $size }}"></iconify-icon>
        @elseif ($color == 'success' && is_null($icon))
             <iconify-icon icon="mdi:checkbox-marked-circle-outline" class="f-{{ $size }}"></iconify-icon>
        @else
            <iconify-icon icon="{{ $icon }}" class="f-{{ $size }}"></iconify-icon>
        @endif
    </div>
    {{ $slot }}
</div>