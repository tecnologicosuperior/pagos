@props(['target', 'color' => 'primary'])
<div class="modal-content" wire:loading="{{ $target }}">
    <div class="modal-header bg-{{ $color }} text-white">
        <h5 class="modal-title">Cargando...</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
    </div>
    <div class="modal-body">
        <div class="text-center">
            <div class="spinner-border text-{{ $color }}" role="status">
                <span class="visually-hidden">Cargando...</span>
            </div>
        </div>
    </div>
</div>