<div class="row justify-content-center py-5">
    <div class="col-xl-7 col-lg-9">
        <div class="card m-b-40">
            <div class="card-body">
                <div class="text-center mb-4">
                    <img src="{{ asset(config('app.logo')) }}" alt="{{ config('app.name') }}" class="logo-light" width="210">
                    <img src="{{ asset(config('app.logo-inv')) }}" alt="{{ config('app.name') }}" class="logo-dark" width="210">
                </div>

                <h4 class="f-w-700">Realizar un Pago</h4>
                <p class="text-body-secondary mb-0">Diligencia tus datos y el concepto del pago para generar un enlace de pago seguro con Paymentez.</p>

                @if ($enlacePago)
                    <div class="mt-4 text-center" x-data="{ copiado: false }">
                        <iconify-icon icon="mdi:check-circle-outline" class="text-success f-64" aria-hidden="true"></iconify-icon>
                        <h5 class="f-w-700 mt-2">¡Tu enlace de pago está listo!</h5>
                        <p class="mb-3">Ábrelo para completar el pago de <b>{{ Str::currency($valor) }}</b> por concepto de <b>{{ $concepto }}</b>, o cópialo para compartirlo.</p>
                        <div class="input-group mb-3">
                            <span class="input-group-text"><iconify-icon icon="mdi:link-variant"></iconify-icon></span>
                            <input type="text" class="form-control" value="{{ $enlacePago }}" readonly aria-label="Enlace de pago">
                            <button type="button" class="btn btn-outline-primary" x-on:click="navigator.clipboard.writeText(@js($enlacePago)); copiado = true; setTimeout(() => copiado = false, 2000)">
                                <iconify-icon x-bind:icon="copiado ? 'mdi:check' : 'mdi:content-copy'" icon="mdi:content-copy"></iconify-icon>
                                <span x-text="copiado ? 'Copiado' : 'Copiar'">Copiar</span>
                            </button>
                        </div>
                        <div class="d-grid gap-2">
                            <a href="{{ $enlacePago }}" target="_blank" rel="noopener" class="btn btn-primary">
                                <iconify-icon icon="mdi:credit-card-outline"></iconify-icon> Pagar
                            </a>
                            <x-button color="secondary" target="nuevoEnlace">Generar Otro Enlace</x-button>
                        </div>
                    </div>
                @else
                    <form wire:submit.prevent="generarEnlacePago" class="mt-3" novalidate>
                        <div class="row">
                            <div class="col-lg-6 mb-2">
                                <x-form.input label="Nombre *" field="nombre" icon="mdi:account" placeholder="Nombres" wire:model.live.debounce.400ms="nombre"/>
                            </div>
                            <div class="col-lg-6 mb-2">
                                <x-form.input label="Apellido *" field="apellido" icon="mdi:account-outline" placeholder="Apellidos" wire:model.live.debounce.400ms="apellido"/>
                            </div>
                            <div class="col-lg-6 mb-2">
                                <x-form.select label="Tipo de Documento *" field="tipo-documento" icon="mdi:card-account-details-outline" wire:model.live.debounce.400ms="tipoDocumento">
                                    @foreach ($tiposDocumento as $tipo)
                                        <option value="{{ $tipo }}" wire:key="tipo-documento-{{ $loop->index }}">{{ $tipo }}</option>
                                    @endforeach
                                </x-form.select>
                            </div>
                            <div class="col-lg-6 mb-2">
                                <x-form.input label="Documento *" field="documento" icon="mdi:numeric" placeholder="1234567890" wire:model.live.debounce.400ms="documento"/>
                            </div>
                            <div class="col-lg-12 mb-2">
                                <x-form.input label="Correo *" field="correo" type="email" icon="mdi:at" placeholder="mail@example.com" wire:model.live.debounce.400ms="correo"/>
                            </div>
                            <div class="col-lg-8 mb-2">
                                <x-form.input label="Concepto *" field="concepto" icon="mdi:text" placeholder="¿Qué vas a pagar?" wire:model.live.debounce.400ms="concepto"/>
                            </div>
                            <div class="col-lg-4 mb-2">
                                <x-form.input label="Valor *" field="valor" type="number" icon="mdi:currency-usd" placeholder="0" min="1000" step="1" wire:model.live.debounce.400ms="valor"/>
                            </div>
                            <div class="col-lg-12 mb-2">
                                <x-form.textarea label="Observación" field="observacion" rows="3" placeholder="Información adicional sobre el pago (opcional)" wire:model.live.debounce.400ms="observacion"/>
                            </div>
                        </div>
                        @error('enlacePago')
                            <x-alert color="danger" size="20" class="py-2" role="alert">{{ $message }}</x-alert>
                        @enderror
                        <div class="d-grid gap-2">
                            <x-button type="submit" target="generarEnlacePago">Generar Enlace de Pago</x-button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
