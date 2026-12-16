@props(['titulo', 'mensaje', 'color', 'icono'])
<x-layout>

    <x-slot:title>{{ $titulo }}</x-slot:title>

    <div class="row justify-content-center align-items-center min-vh-100 py-5">
        <div class="col-xl-6 col-lg-8">
            <div class="card text-center">
                <div class="card-body p-5">
                    <img src="{{ asset(config('app.logo')) }}" alt="{{ config('app.name') }}" class="logo-light mb-4" width="180">
                    <img src="{{ asset(config('app.logo-inv')) }}" alt="{{ config('app.name') }}" class="logo-dark mb-4" width="180">
                    <div><iconify-icon icon="{{ $icono }}" class="text-{{ $color }} f-72" aria-hidden="true"></iconify-icon></div>
                    <h1 class="f-w-700 mt-2">{{ $titulo }}</h1>
                    <p class="f-20 text-body-secondary">{{ $mensaje }}</p>
                    <a href="{{ route('pagos.formulario') }}" class="btn btn-outline-{{ $color }} mt-2">
                        <iconify-icon icon="mdi:arrow-top-left"></iconify-icon> Regresar al formulario de pago
                    </a>
                </div>
            </div>
        </div>
    </div>

</x-layout>
