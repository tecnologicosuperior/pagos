<div>
    <div class="page-header">
        <div class="page-title">
            <h4>Notificaciones de pago</h4>
            <h6>Eventos recibidos de los proveedores y estado de sus entregas</h6>
        </div>
        <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary btn-sm">
            <iconify-icon icon="mdi:arrow-left"></iconify-icon> Volver
        </a>
    </div>

    <div class="card m-b-40">
        <div class="card-header">
            <div class="row g-2 align-items-end">
                <div class="col-md-4">
                    <x-form.input label="Referencia o transacción" field="buscar" icon="mdi:magnify" placeholder="Buscar..." wire:model.live.debounce.400ms="buscar" />
                </div>
                <div class="col-md-2">
                    <x-form.select label="Estado" field="estado" placeholder="Todos" wire:model.live="estado">
                        @foreach ($estados as $opcion)
                            <option value="{{ $opcion }}" wire:key="estado-{{ $opcion }}">{{ $opcion }}</option>
                        @endforeach
                    </x-form.select>
                </div>
                <div class="col-md-2">
                    <x-form.input type="date" label="Desde" field="fecha-desde" wire:model.live.debounce.400ms="fechaDesde" />
                </div>
                <div class="col-md-2">
                    <x-form.input type="date" label="Hasta" field="fecha-hasta" wire:model.live.debounce.400ms="fechaHasta" />
                </div>
                <div class="col-md-2">
                    <div class="form-field">
                        <button type="button" class="btn btn-outline-secondary w-100" wire:click="limpiarFiltros">
                            <iconify-icon icon="mdi:filter-remove-outline"></iconify-icon> Limpiar
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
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
                                <td class="fw-semibold">{{ $notificacion->transaccion_id }}</td>
                                <td>{{ $notificacion->referencia ?? '—' }}</td>
                                <td>{{ $notificacion->estado }}</td>
                                <td>
                                    <div class="d-flex flex-wrap gap-1">
                                        @forelse ($notificacion->entregas as $entrega)
                                            <span wire:key="entrega-{{ $entrega->id }}" @class([
                                                'badge badge-soft',
                                                'badge-soft-success' => $entrega->estado === 'Entregada',
                                                'badge-soft-warning' => $entrega->estado === 'Pendiente',
                                                'badge-soft-danger' => $entrega->estado === 'Fallida',
                                            ])>{{ $entrega->destino }}: {{ $entrega->estado }}</span>
                                        @empty
                                            <span class="small text-body-secondary">Sin destino</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('notificaciones.show', $notificacion) }}" class="btn btn-sm btn-outline-primary text-nowrap">
                                        <iconify-icon icon="mdi:eye"></iconify-icon> Ver
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-body-secondary py-4">No hay notificaciones con los filtros seleccionados.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if ($notificaciones->hasPages())
            <div class="card-footer">
                {{ $notificaciones->links() }}
            </div>
        @endif
    </div>
</div>
