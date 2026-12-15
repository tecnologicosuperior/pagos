<div class="card m-b-40">
    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
        <h2 class="mb-0">Notificaciones de pago</h2>
        <a href="{{ route('dashboard') }}" class="btn btn-light btn-sm">
            <iconify-icon icon="mdi:arrow-left"></iconify-icon> Volver
        </a>
    </div>
    <div class="card-body">
        <div class="row g-2 m-b-20">
            <div class="col-md-4">
                <label for="buscar" class="form-label">Referencia o transacción</label>
                <input id="buscar" type="text" class="form-control" placeholder="Buscar..." wire:model.live.debounce.400ms="buscar">
            </div>
            <div class="col-md-2">
                <label for="estado" class="form-label">Estado</label>
                <select id="estado" class="form-select" wire:model.live="estado">
                    <option value="">Todos</option>
                    @foreach ($estados as $opcion)
                        <option value="{{ $opcion }}" wire:key="estado-{{ $opcion }}">{{ $opcion }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label for="fecha-desde" class="form-label">Desde</label>
                <input id="fecha-desde" type="date" class="form-control" wire:model.live.debounce.400ms="fechaDesde">
            </div>
            <div class="col-md-2">
                <label for="fecha-hasta" class="form-label">Hasta</label>
                <input id="fecha-hasta" type="date" class="form-control" wire:model.live.debounce.400ms="fechaHasta">
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="button" class="btn btn-secondary w-100" wire:click="limpiarFiltros">Limpiar</button>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Proveedor</th>
                        <th>Transacción</th>
                        <th>Referencia</th>
                        <th>Estado</th>
                        <th>Entregas</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($notificaciones as $notificacion)
                        <tr wire:key="notificacion-{{ $notificacion->id }}">
                            <td class="text-nowrap">{{ $notificacion->created_at?->format('Y-m-d H:i:s') }}</td>
                            <td>{{ $notificacion->proveedor }}</td>
                            <td>{{ $notificacion->transaccion_id }}</td>
                            <td>{{ $notificacion->referencia ?? '—' }}</td>
                            <td>{{ $notificacion->estado }}</td>
                            <td>
                                @forelse ($notificacion->entregas as $entrega)
                                    <span wire:key="entrega-{{ $entrega->id }}" @class([
                                        'badge',
                                        'text-bg-success' => $entrega->estado === 'Entregada',
                                        'text-bg-warning' => $entrega->estado === 'Pendiente',
                                        'text-bg-danger' => $entrega->estado === 'Fallida',
                                    ])>{{ $entrega->destino }}: {{ $entrega->estado }}</span>
                                @empty
                                    <span class="small text-body-secondary">Sin destino</span>
                                @endforelse
                            </td>
                            <td class="text-end">
                                <a href="{{ route('notificaciones.show', $notificacion) }}" class="btn btn-sm btn-info text-white">
                                    <iconify-icon icon="mdi:eye"></iconify-icon> Ver
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-body-secondary">No hay notificaciones con los filtros seleccionados.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="m-t-10">
            {{ $notificaciones->links() }}
        </div>
    </div>
</div>
