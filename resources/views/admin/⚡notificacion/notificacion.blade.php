<div>
    <div class="page-header">
        <div class="page-title">
            <h4>Notificación {{ $notificacion->transaccion_id }}</h4>
            <h6>Recibida el {{ $notificacion->created_at?->format('Y-m-d H:i:s') }}</h6>
        </div>
        <a href="{{ route('notificaciones.index') }}" class="btn btn-outline-secondary btn-sm">
            <iconify-icon icon="mdi:arrow-left"></iconify-icon> Volver<span class="visually-hidden"> al listado de notificaciones</span>
        </a>
    </div>

    <div class="detail-columns m-b-40" x-data="{
        pestana: 'recibido',
        pestanas: ['recibido', 'reenviado'],
        copiado: '',
        aviso: '',
        temporizador: null,
        activar(pestana, enfocar = false) {
            this.pestana = pestana;
            if (enfocar) {
                this.$nextTick(() => this.$refs['tab-' + pestana].focus());
            }
        },
        mover(paso) {
            const total = this.pestanas.length;
            this.activar(this.pestanas[(this.pestanas.indexOf(this.pestana) + paso + total) % total], true);
        },
        copiar(clave, etiqueta) {
            const texto = this.$refs[clave].textContent;
            const listo = () => {
                this.copiado = clave;
                this.aviso = etiqueta + ' copiado al portapapeles.';
                clearTimeout(this.temporizador);
                this.temporizador = setTimeout(() => { this.copiado = ''; this.aviso = ''; }, 2000);
            };
            const respaldo = () => {
                const area = document.createElement('textarea');
                area.value = texto;
                area.setAttribute('readonly', '');
                area.style.position = 'fixed';
                area.style.opacity = '0';
                document.body.appendChild(area);
                area.select();
                const exito = document.execCommand('copy');
                area.remove();
                if (exito) {
                    listo();
                } else {
                    this.aviso = 'No se pudo copiar; selecciona el texto y cópialo manualmente.';
                }
            };
            navigator.clipboard?.writeText ? navigator.clipboard.writeText(texto).then(listo, respaldo) : respaldo();
        },
    }">
        <div>
            <section class="card" aria-labelledby="titulo-resumen">
                <div class="card-header">
                    <h5 class="card-title" id="titulo-resumen">Resumen del evento</h5>
                </div>
                <div class="card-body">
                    <div class="attention-box tone-{{ $atencion['color'] }}">
                        <iconify-icon icon="{{ $atencion['icono'] }}" class="attention-box-icon" aria-hidden="true"></iconify-icon>
                        <div>
                            <p class="attention-box-title">{{ $atencion['etiqueta'] }}</p>
                            <p class="attention-box-text">{{ $atencion['texto'] }}</p>
                        </div>
                    </div>

                    <dl class="detail-list">
                        <div class="detail-item">
                            <dt class="detail-label">Estado del pago</dt>
                            <dd class="detail-value">
                                <span class="status-pill"><iconify-icon icon="{{ $iconoEstadoPago }}" aria-hidden="true"></iconify-icon>{{ $notificacion->estado }}</span>
                            </dd>
                        </div>
                        <div class="detail-item">
                            <dt class="detail-label">Evento</dt>
                            <dd class="detail-value">
                                <span class="font-monospace small text-break" x-ref="uuid">{{ $notificacion->uuid }}</span>
                                <button type="button" class="btn btn-icon btn-icon-sm" title="Copiar identificador del evento" aria-label="Copiar identificador del evento" @click="copiar('uuid', 'Identificador del evento')">
                                    <iconify-icon icon="mdi:content-copy" :icon="copiado === 'uuid' ? 'mdi:check' : 'mdi:content-copy'" aria-hidden="true"></iconify-icon>
                                </button>
                            </dd>
                        </div>
                        <div class="detail-item">
                            <dt class="detail-label">Proveedor</dt>
                            <dd class="detail-value">{{ Str::ucfirst($notificacion->proveedor) }}</dd>
                        </div>
                        <div class="detail-item">
                            <dt class="detail-label">Transacción</dt>
                            <dd class="detail-value">{{ $notificacion->transaccion_id }}</dd>
                        </div>
                        <div class="detail-item">
                            <dt class="detail-label">Referencia</dt>
                            <dd class="detail-value">
                                @if ($notificacion->referencia)
                                    {{ $notificacion->referencia }}
                                @else
                                    <span aria-hidden="true">—</span><span class="visually-hidden">Sin dato</span>
                                @endif
                            </dd>
                        </div>
                        <div class="detail-item">
                            <dt class="detail-label">Recibida</dt>
                            <dd class="detail-value">{{ $notificacion->created_at?->format('Y-m-d H:i:s') }}</dd>
                        </div>
                    </dl>
                </div>
            </section>

            <section aria-labelledby="titulo-entregas">
                <div class="section-head">
                    <h5 class="section-title" id="titulo-entregas">Entregas</h5>
                    <p class="section-subtitle">{{ $resumenEntregas }}</p>
                </div>

                @forelse ($notificacion->entregas as $entrega)
                    @php($estadoEntrega = $estadosEntrega[$entrega->estado] ?? ['color' => 'muted', 'icono' => 'mdi:information-outline'])
                    <article wire:key="entrega-{{ $entrega->id }}" class="card delivery edge-{{ $estadoEntrega['color'] }}" aria-labelledby="destino-{{ $entrega->id }}">
                        <div class="delivery-head">
                            <div class="delivery-title">
                                <iconify-icon icon="mdi:server-network" class="delivery-icon" aria-hidden="true"></iconify-icon>
                                <h6 id="destino-{{ $entrega->id }}">{{ Str::ucfirst($entrega->destino) }}</h6>
                                <span @class(['badge badge-soft', 'badge-soft-' . $estadoEntrega['color'] => $estadoEntrega['color'] !== 'muted'])>
                                    <iconify-icon icon="{{ $estadoEntrega['icono'] }}" aria-hidden="true"></iconify-icon>{{ $entrega->estado }}
                                </span>
                            </div>
                            <x-button target="reenviar({{ $entrega->id }})" color="outline-warning" size="16px" class="btn-sm text-nowrap btn-reenviar"
                                wire:click="reenviar({{ $entrega->id }})"
                                wire:confirm="¿Reenviar el evento a {{ Str::ucfirst($entrega->destino) }}? La entrega volverá a Pendiente con cero intentos.">
                                <iconify-icon icon="mdi:send"></iconify-icon> Reenviar<span class="visually-hidden"> el evento a {{ Str::ucfirst($entrega->destino) }}</span>
                            </x-button>
                        </div>

                        <dl class="delivery-stats">
                            <div>
                                <dt>Intentos</dt>
                                <dd>{{ $entrega->intentos }} de {{ $intentosMaximos }}</dd>
                            </div>
                            <div>
                                <dt>Código HTTP</dt>
                                <dd>
                                    @if ($entrega->codigo_respuesta !== null)
                                        {{ $entrega->codigo_respuesta }}
                                    @else
                                        <span aria-hidden="true">—</span><span class="visually-hidden">Sin dato</span>
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt>Último intento</dt>
                                <dd>
                                    @if ($entrega->ultimo_intento_en)
                                        {{ $entrega->ultimo_intento_en->format('Y-m-d H:i:s') }}
                                    @else
                                        <span aria-hidden="true">—</span><span class="visually-hidden">Sin dato</span>
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt>Entregada</dt>
                                <dd>
                                    @if ($entrega->entregada_en)
                                        {{ $entrega->entregada_en->format('Y-m-d H:i:s') }}
                                    @else
                                        <span aria-hidden="true">—</span><span class="visually-hidden">Sin dato</span>
                                    @endif
                                </dd>
                            </div>
                        </dl>

                        <div class="delivery-response">
                            <p class="detail-label">Respuesta del destino</p>
                            @if (Str::length((string) $entrega->respuesta) > 120)
                                <div x-data="{ abierta: false }">
                                    <pre class="delivery-response-text is-clamped" :class="{ 'is-clamped': !abierta }" id="respuesta-{{ $entrega->id }}">{{ $entrega->respuesta }}</pre>
                                    <button type="button" class="btn btn-link btn-sm p-0" aria-controls="respuesta-{{ $entrega->id }}" aria-expanded="false" :aria-expanded="abierta" @click="abierta = !abierta" x-text="abierta ? 'Ver menos' : 'Ver respuesta completa'">Ver respuesta completa</button>
                                </div>
                            @elseif ((string) $entrega->respuesta !== '')
                                <pre class="delivery-response-text">{{ $entrega->respuesta }}</pre>
                            @else
                                <p class="mb-0"><span aria-hidden="true">—</span><span class="visually-hidden">Sin respuesta</span></p>
                            @endif
                        </div>

                        @if ($entrega->estado === 'Pendiente' && $entrega->intentos === 0 && $entrega->codigo_respuesta !== null)
                            <p class="delivery-hint">
                                <iconify-icon icon="mdi:information-outline" aria-hidden="true"></iconify-icon>
                                <span>Reenvío programado. El código y la respuesta son del intento anterior.</span>
                            </p>
                        @endif
                    </article>
                @empty
                    <div class="card empty-card">
                        <iconify-icon icon="mdi:minus-circle-outline" aria-hidden="true"></iconify-icon>
                        <p class="mb-0">La referencia no tiene destino configurado; no hay entregas.</p>
                    </div>
                @endforelse
            </section>
        </div>

        <aside class="card json-viewer" aria-labelledby="titulo-json">
            <div class="card-header json-viewer-header">
                <h5 class="card-title" id="titulo-json">Contenido JSON</h5>
                <div class="json-tabs" role="tablist" aria-labelledby="titulo-json"
                    @keydown.arrow-right.prevent="mover(1)" @keydown.arrow-left.prevent="mover(-1)"
                    @keydown.home.prevent="activar('recibido', true)" @keydown.end.prevent="activar('reenviado', true)">
                    <button type="button" class="json-tab" role="tab" id="tab-recibido" aria-controls="panel-recibido" x-ref="tab-recibido"
                        aria-selected="true" :aria-selected="pestana === 'recibido'" :tabindex="pestana === 'recibido' ? 0 : -1" @click="activar('recibido')">Recibido</button>
                    <button type="button" class="json-tab" role="tab" id="tab-reenviado" aria-controls="panel-reenviado" x-ref="tab-reenviado"
                        aria-selected="false" tabindex="-1" :aria-selected="pestana === 'reenviado'" :tabindex="pestana === 'reenviado' ? 0 : -1" @click="activar('reenviado')">Reenviado</button>
                </div>
            </div>

            <div class="json-panel" role="tabpanel" id="panel-recibido" aria-labelledby="tab-recibido" x-show="pestana === 'recibido'">
                <div class="json-panel-bar">
                    <p class="json-panel-note">Webhook original de {{ Str::ucfirst($notificacion->proveedor) }}, tal como llegó · {{ $tamanoContenido }}</p>
                    <button type="button" class="btn btn-sm btn-outline-secondary text-nowrap" @click="copiar('contenido', 'Contenido recibido')">
                        <iconify-icon icon="mdi:content-copy" :icon="copiado === 'contenido' ? 'mdi:check' : 'mdi:content-copy'" aria-hidden="true"></iconify-icon>
                        <span x-text="copiado === 'contenido' ? 'Copiado' : 'Copiar'">Copiar</span><span class="visually-hidden"> contenido recibido</span>
                    </button>
                </div>
                <pre class="code-block json-code" tabindex="0" aria-label="JSON del contenido recibido" x-ref="contenido"><code>{{ $contenido }}</code></pre>
            </div>

            <div class="json-panel" role="tabpanel" id="panel-reenviado" aria-labelledby="tab-reenviado" x-show="pestana === 'reenviado'" style="display: none">
                <div class="json-panel-bar">
                    <p class="json-panel-note">Evento normalizado que recibe cada destino · {{ $tamanoEvento }}</p>
                    <button type="button" class="btn btn-sm btn-outline-secondary text-nowrap" @click="copiar('evento', 'Evento reenviado')">
                        <iconify-icon icon="mdi:content-copy" :icon="copiado === 'evento' ? 'mdi:check' : 'mdi:content-copy'" aria-hidden="true"></iconify-icon>
                        <span x-text="copiado === 'evento' ? 'Copiado' : 'Copiar'">Copiar</span><span class="visually-hidden"> evento reenviado</span>
                    </button>
                </div>
                <pre class="code-block json-code" tabindex="0" aria-label="JSON del evento reenviado" x-ref="evento"><code>{{ $evento }}</code></pre>
            </div>

            <span class="visually-hidden" role="status" aria-live="polite" x-text="aviso"></span>
        </aside>
    </div>
</div>
