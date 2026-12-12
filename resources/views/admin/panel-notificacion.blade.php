<x-layout>

    <x-slot:title>Notificación {{ $notificacion->transaccion_id }}</x-slot:title>

    <div class="row mt-3">
        <div class="col-12">
            <livewire:admin::notificacion :notificacion="$notificacion" />
        </div>
    </div>

</x-layout>
