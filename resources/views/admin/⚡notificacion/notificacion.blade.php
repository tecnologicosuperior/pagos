<div>
    <div class="page-header">
        <div class="page-title">
            <h4>Notificación {{ $notificacion->transaccion_id }}</h4>
            <h6>Recibida el {{ $notificacion->created_at?->format('Y-m-d H:i:s') }}</h6>
        </div>
        <a href="{{ route('notificaciones.index') }}" class="btn btn-outline-secondary btn-sm">
            <iconify-icon icon="mdi:arrow-left"></iconify-icon> Volver
        </a>
    </div>

    <div class="card">
        <div class="card-header">
            <h5 class="card-title">Datos del evento</h5>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6 col-xl-4">
                    <div class="detail-item">
                        <span class="detail-label">Evento</span>
                        <span class="detail-value text-break">{{ $notificacion->uuid }}</span>
                    </div>
                </div>
                <div class="col-md-6 col-xl-4">
                    <div class="detail-item">
                        <span class="detail-label">Proveedor</span>
                        <span class="detail-value">{{ $notificacion->proveedor }}</span>
                    </div>
                </div>
                <div class="col-md-6 col-xl-4">
                    <div class="detail-item">
                        <span class="detail-label">Transacción</span>
                        <span class="detail-value">{{ $notificacion->transaccion_id }}</span>
                    </div>
                </div>
                <div class="col-md-6 col-xl-4">
                    <div class="detail-item">
                        <span class="detail-label">Referencia</span>
                        <span class="detail-value">{{ $notificacion->referencia ?? '—' }}</span>
                    </div>
                </div>
                <div class="col-md-6 col-xl-4">
                    <div class="detail-item">
                        <span class="detail-label">Estado</span>
                        <span class="detail-value">{{ $notificacion->estado }}</span>
                    </div>
                </div>
                <div class="col-md-6 col-xl-4">
                    <div class="detail-item">
                        <span class="detail-label">Recibida</span>
                        <span class="detail-value">{{ $notificacion->created_at?->format('Y-m-d H:i:s') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h5 class="card-title">Entregas</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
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
                                <td class="fw-semibold">{{ $entrega->destino }}</td>
                                <td>
                                    <span @class([
                                        'badge badge-soft',
                                        'badge-soft-success' => $entrega->estado === 'Entregada',
                                        'badge-soft-warning' => $entrega->estado === 'Pendiente',
                                        'badge-soft-danger' => $entrega->estado === 'Fallida',
                                    ])>{{ $entrega->estado }}</span>
                                </td>
                                <td>{{ $entrega->intentos }}</td>
                                <td>{{ $entrega->codigo_respuesta ?? '—' }}</td>
                                <td class="small text-break">{{ Str::limit((string) $entrega->respuesta, 300) }}</td>
                                <td class="text-nowrap">{{ $entrega->ultimo_intento_en?->format('Y-m-d H:i:s') ?? '—' }}</td>
                                <td class="text-nowrap">{{ $entrega->entregada_en?->format('Y-m-d H:i:s') ?? '—' }}</td>
                                <td class="text-end">
                                    <x-button target="reenviar({{ $entrega->id }})" color="warning" size="16px" class="btn-sm text-nowrap"
                                        wire:click="reenviar({{ $entrega->id }})"
                                        wire:confirm="¿Reenviar el evento a {{ $entrega->destino }}? La entrega volverá a Pendiente con cero intentos.">
                                        <iconify-icon icon="mdi:send"></iconify-icon> Reenviar
                                    </x-button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-body-secondary py-4">La referencia no tiene destino configurado; no hay entregas.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="row g-3 m-b-40">
        <div class="col-lg-6">
            <div class="card h-100 mb-0">
                <div class="card-header">
                    <h5 class="card-title">Contenido recibido</h5>
                </div>
                <div class="card-body">
                    <pre class="code-block"><code>{{ $contenido }}</code></pre>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card h-100 mb-0">
                <div class="card-header">
                    <h5 class="card-title">Evento reenviado</h5>
                </div>
                <div class="card-body">
                    <pre class="code-block"><code>{{ $evento }}</code></pre>
                </div>
            </div>
        </div>
    </div>
</div>
