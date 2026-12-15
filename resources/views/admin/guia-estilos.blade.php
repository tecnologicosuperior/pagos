<x-layout>

    <x-slot:title>Guía de estilos</x-slot:title>

    <div class="row mt-3">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h2 class="mb-0">Guía de estilos</h2>
                </div>
                <div class="card-body">
                    <p>Página de referencia visual de los estilos de <code>resources/css/app.css</code> y de los componentes de la aplicación.</p>
                </div>
                <div class="card-footer d-flex gap-2">
                    <a href="{{ route('notificaciones.index') }}" class="btn btn-primary">
                        <iconify-icon icon="mdi:bell-ring-outline"></iconify-icon> Notificaciones
                    </a>
                    <a onclick="document.querySelector('#logout-form').submit();" class="btn btn-danger">Logout</a>
                    <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">@csrf</form>
                    <livewire:swal-button />
                    <a type="button" data-theme-toggle class="btn btn-info text-white d-flex align-items-center f-20" aria-label="{{ __('Toggle dark mode') }}">
                        <iconify-icon class="dark-mode" icon="mdi:lightbulb"></iconify-icon>
                        <iconify-icon class="light-mode" icon="mdi:lightbulb-outline"></iconify-icon>
                    </a>
                </div>
            </div>
        </div>
        <div class="col-12 mt-3">
            <livewire:admin::guia-estilos />
        </div>
    </div>

</x-layout>
