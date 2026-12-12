<div class="card m-b-40">
    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
        <h2 class="mb-0">Notificación {{ $notificacion->transaccion_id }}</h2>
        <a href="{{ route('notificaciones.index') }}" class="btn btn-light btn-sm">
            <iconify-icon icon="mdi:arrow-left"></iconify-icon> Volver
        </a>
    </div>
    <div class="card-body">
        <dl class="row m-b-20">
            <dt class="col-sm-3">Evento</dt>
            <dd class="col-sm-9">{{ $notificacion->uuid }}</dd>
            <dt class="col-sm-3">Proveedor</dt>
            <dd class="col-sm-9">{{ $notificacion->proveedor }}</dd>
            <dt class="col-sm-3">Transacción</dt>
            <dd class="col-sm-9">{{ $notificacion->transaccion_id }}</dd>
            <dt class="col-sm-3">Referencia</dt>
            <dd class="col-sm-9">{{ $notificacion->referencia ?? '—' }}</dd>
            <dt class="col-sm-3">Estado</dt>
            <dd class="col-sm-9">{{ $notificacion->estado }}</dd>
            <dt class="col-sm-3">Recibida</dt>
            <dd class="col-sm-9">{{ $notificacion->created_at?->format('Y-m-d H:i:s') }}</dd>
        </dl>

        <h4 class="f-w-700">Entregas</h4>
        <div class="table-responsive m-b-20">
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>Destino</th>
                        <th>Estado</th>
                        <th>Intentos</th>
                        <th>Código</th>
                        <th>Respuesta</th>
                        <th>Último intento</th>
                        <th>Entregada</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($notificacion->entregas as $entrega)
                        <tr wire:key="entrega-{{ $entrega->id }}">
                            <td>{{ $entrega->destino }}</td>
                            <td>
                                <span @class([
                                    'badge',
                                    'text-bg-success' => $entrega->estado === 'Entregada',
                                    'text-bg-warning' => $entrega->estado === 'Pendiente',
                                    'text-bg-danger' => $entrega->estado === 'Fallida',
                                ])>{{ $entrega->estado }}</span>
                            </td>
                            <td>{{ $entrega->intentos }}</td>
                            <td>{{ $entrega->codigo_respuesta ?? '—' }}</td>
                            <td class="small text-break">{{ Str::limit((string) $entrega->respuesta, 300) }}</td>
                            <td class="text-nowrap">{{ $entrega->ultimo_intento_en?->format('Y-m-d H:i:s') ?? '—' }}</td>
                            <td class="text-nowrap">{{ $entrega->entregada_en?->format('Y-m-d H:i:s') ?? '—' }}</td>
                            <td class="text-end">
                                <x-button target="reenviar({{ $entrega->id }})" color="warning" size="16px" class="btn-sm"
                                    wire:click="reenviar({{ $entrega->id }})"
                                    wire:confirm="¿Reenviar el evento a {{ $entrega->destino }}? La entrega volverá a Pendiente con cero intentos.">
                                    <iconify-icon icon="mdi:send"></iconify-icon> Reenviar
                                </x-button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-body-secondary">La referencia no tiene destino configurado; no hay entregas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="row g-3">
            <div class="col-lg-6">
                <h4 class="f-w-700">Contenido recibido</h4>
                <pre class="small border rounded p-2 mb-0"><code>{{ $contenido }}</code></pre>
            </div>
            <div class="col-lg-6">
                <h4 class="f-w-700">Evento reenviado</h4>
                <pre class="small border rounded p-2 mb-0"><code>{{ $evento }}</code></pre>
            </div>
        </div>
    </div>
</div>
