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

            <div class="filter-chips" role="group" aria-label="Filtrar por atención de entregas">
                <span class="filter-chips-title">Atención:</span>
                <button type="button" wire:key="atencion-todas" class="chip" aria-pressed="{{ $atencionActiva === '' ? 'true' : 'false' }}" wire:click="$set('atencion', '')">
                    <span class="chip-dot" aria-hidden="true"></span>Todas <span class="chip-count">{{ $conteos['todas'] }}</span>
                </button>
                @foreach ($filtrosAtencion as $clave => $filtro)
                    <button type="button" wire:key="atencion-{{ $clave }}" class="chip" aria-pressed="{{ $atencionActiva === $clave ? 'true' : 'false' }}" wire:click="$set('atencion', '{{ $clave }}')">
                        <span class="chip-dot bg-{{ $filtro['color'] }}" aria-hidden="true"></span>{{ $filtro['etiqueta'] }} <span class="chip-count">{{ $conteos[$clave] }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <caption class="visually-hidden">Notificaciones de pago recibidas, más recientes primero; las filas se tiñen según la peor entrega</caption>
                    <thead>
                        <tr>
                            <th scope="col">Atención</th>
                            <th scope="col">Fecha</th>
                            <th scope="col">Proveedor</th>
                            <th scope="col">Transacción</th>
                            <th scope="col">Referencia</th>
                            <th scope="col">Estado</th>
                            <th scope="col">Entregas</th>
                            <th scope="col"><span class="visually-hidden">Acciones</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($notificaciones as $notificacion)
                            @php($fila = $atenciones[$notificacion->id])
                            <tr wire:key="notificacion-{{ $notificacion->id }}" @class([
                                'row-accent table-danger' => $fila['color'] === 'danger',
                                'row-accent table-warning' => $fila['color'] === 'warning',
                            ])>
                                <td>
                                    <span class="attention attention-{{ $fila['color'] }}">
                                        <iconify-icon icon="{{ $fila['icono'] }}" aria-hidden="true"></iconify-icon>{{ $fila['etiqueta'] }}
                                    </span>
                                </td>
                                <td class="text-nowrap">{{ $notificacion->created_at?->format('Y-m-d H:i:s') }}</td>
                                <td>{{ Str::ucfirst($notificacion->proveedor) }}</td>
                                <th scope="row" class="fw-semibold">{{ $notificacion->transaccion_id }}</th>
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
                                            ])>
                                                @isset($iconosEntrega[$entrega->estado])
                                                    <iconify-icon icon="{{ $iconosEntrega[$entrega->estado] }}" aria-hidden="true"></iconify-icon>
                                                @endisset
                                                {{ Str::ucfirst($entrega->destino) }}: {{ $entrega->estado }}
                                            </span>
                                        @empty
                                            <span class="small text-body-secondary">Sin destino</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('notificaciones.show', $notificacion) }}" class="btn btn-sm btn-outline-primary text-nowrap">
                                        <iconify-icon icon="mdi:eye"></iconify-icon> Ver<span class="visually-hidden"> notificación {{ $notificacion->transaccion_id }}</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-body-secondary py-4">No hay notificaciones con los filtros seleccionados.</td>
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
