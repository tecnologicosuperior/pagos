<div class="card m-b-40" x-data>
    <div class="card-header bg-secondary text-white">
        <h2>Guía de estilos</h2>
    </div>
    <div class="card-body">
        <p class="mb-0 small text-body-secondary m-b-10">Muestra de los colores, utilidades y componentes de <code>resources/css/app.css</code>. Cambia el tema con con el botón flotante de la esquina inferior izquierda o con el de la tarjeta superior para revisar ambos modos.</p>
        <hr>

        {{-- 1. Colores --}}
        <h4 class="f-w-700">1. Colores</h4>
        <p class="small text-body-secondary">Cada fila aplica una variante de color a las utilidades de texto, enlace, borde y fondo. Las tres primeras salen de la institución activa; en <code>.text-bg-*</code> el texto elige blanco o negro según la claridad del color.</p>
        <div class="table-responsive m-b-20">
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>Variante</th>
                        <th><code>.text-bg-*</code></th>
                        <th><code>.text-*</code></th>
                        <th><code>.link-*</code></th>
                        <th><code>.border-*</code></th>
                        <th><code>.bg-*</code> + <code>.bg-opacity-25</code></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($colores as $color)
                        <tr wire:key="color-{{ $color }}">
                            <td><code>{{ $color }}</code></td>
                            <td><span class="badge text-bg-{{ $color }}">Texto de contraste</span></td>
                            <td><span class="text-{{ $color }} f-w-600">Texto de color</span></td>
                            <td><a href="#" class="link-{{ $color }}" @click.prevent>Enlace (hover)</a></td>
                            <td><span class="d-inline-block p-x-10 p-y-5 border border-2 border-{{ $color }} rounded">Borde</span></td>
                            <td><span class="d-inline-block p-x-10 p-y-5 bg-{{ $color }} bg-opacity-25 rounded">Fondo translúcido</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <h6 class="f-w-700">Tonos derivados, subrayado y anillo de foco</h6>
        <p class="small text-body-secondary">Tonos suaves y enfáticos de cada color (más oscuros en tema claro y más claros en oscuro), color de subrayado de enlaces y color del anillo de <code>.focus-ring</code>. Para ver el anillo, navega hasta el enlace con Tab.</p>
        <div class="table-responsive m-b-20">
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>Variante</th>
                        <th><code>.text-*-emphasis</code></th>
                        <th><code>.bg-*-subtle</code> + <code>.border-*-subtle</code></th>
                        <th><code>.link-underline-*</code></th>
                        <th><code>.focus-ring-*</code></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($colores as $color)
                        <tr wire:key="tono-{{ $color }}">
                            <td><code>{{ $color }}</code></td>
                            <td><span class="text-{{ $color }}-emphasis f-w-600">Texto enfático</span></td>
                            <td><span class="d-inline-block p-x-10 p-y-5 border bg-{{ $color }}-subtle border-{{ $color }}-subtle rounded">Caja suave</span></td>
                            <td><a href="#" class="link-body-emphasis link-underline-{{ $color }} link-underline-opacity-75" @click.prevent>Subrayado de color</a></td>
                            <td><a href="#" class="focus-ring focus-ring-{{ $color }} p-x-5 rounded" @click.prevent>Enfócame con Tab</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <h6 class="f-w-700">Texto negro adaptable y fondo transparente</h6>
        <p class="small text-body-secondary"><code>.text-black</code> cambia a blanco en negrita en el tema oscuro. <code>.bg-none</code> quita el fondo, aquí sobre un <code>.bg-primary</code>.</p>
        <div class="d-flex flex-wrap gap-3 align-items-center m-b-20">
            <span class="text-black">Texto con .text-black</span>
            <span class="bg-primary bg-none border p-x-10 p-y-5 rounded">.bg-primary.bg-none</span>
        </div>
        <hr>

        {{-- 2. Botones --}}
        <h4 class="f-w-700">2. Botones</h4>
        <p class="small text-body-secondary">Variantes sólidas y outline con hover, foco (navega con Tab) y estado deshabilitado. El texto de los botones institucionales se ajusta solo al color.</p>
        <h6 class="f-w-700">Sólidos</h6>
        <div class="d-flex flex-wrap gap-2 m-b-10">
            @foreach ($colores as $color)
                <button type="button" class="btn btn-{{ $color }}" wire:key="btn-{{ $color }}">{{ $color }}</button>
            @endforeach
        </div>
        <h6 class="f-w-700">Outline</h6>
        <div class="d-flex flex-wrap gap-2 m-b-10">
            @foreach ($colores as $color)
                <button type="button" class="btn btn-outline-{{ $color }}" wire:key="btn-outline-{{ $color }}">{{ $color }}</button>
            @endforeach
        </div>
        <h6 class="f-w-700">Deshabilitados</h6>
        <p class="small text-body-secondary">Un <code>&lt;button disabled&gt;</code> y un <code>&lt;a class="btn" disabled&gt;</code>; el enlace no debe responder al clic.</p>
        <div class="d-flex flex-wrap gap-2 m-b-10">
            <button type="button" class="btn btn-primary" disabled>button disabled</button>
            <button type="button" class="btn btn-outline-secondary" disabled>outline disabled</button>
            <a href="#" class="btn btn-tertiary" disabled>a.btn[disabled]</a>
        </div>
        <h6 class="f-w-700">Botón con carga</h6>
        <p class="small text-body-secondary">El componente <code>&lt;x-button&gt;</code> muestra el spinner (<code>.animate-spin</code>) mientras se ejecuta la acción, que tarda 1,5 segundos.</p>
        <div class="m-b-20">
            <x-button target="simularCarga" color="primary">Simular carga</x-button>
        </div>
        <hr>

        {{-- 3. Componentes de Bootstrap --}}
        <h4 class="f-w-700">3. Componentes de Bootstrap</h4>
        <p class="small text-body-secondary">Componentes nativos que usan la paleta propia en lugar del azul y los colores por defecto de Bootstrap.</p>

        <h6 class="f-w-700">Alertas</h6>
        <p class="small text-body-secondary">Usan los tonos suaves (<code>-bg-subtle</code>, <code>-border-subtle</code>, <code>-text-emphasis</code>) derivados de cada color. Tertiary, alert, gray y light-gray son variantes propias. Reemplazan al antiguo <code>.callout</code>: si el primer hijo directo es un ícono, la alerta se vuelve una fila flex centrada; envuelve el texto en un solo elemento. Gray y light-gray van sin ícono para comparar.</p>
        @php
            $iconosAlerta = [
                'primary' => 'mdi:information-outline',
                'secondary' => 'mdi:bookmark-outline',
                'tertiary' => 'mdi:star-outline',
                'info' => 'mdi:lightbulb-on-outline',
                'success' => 'mdi:check-circle-outline',
                'alert' => 'mdi:bell-ring-outline',
                'warning' => 'mdi:alert-outline',
                'danger' => 'mdi:alert-octagon-outline',
            ];
        @endphp
        <div class="row g-2 m-b-10">
            @foreach ($colores as $color)
                <div class="col-md-6 col-xl-4" wire:key="alert-{{ $color }}">
                    <div class="alert alert-{{ $color }} mb-0 p-y-10">
                        @isset($iconosAlerta[$color])
                            <iconify-icon icon="{{ $iconosAlerta[$color] }}"></iconify-icon>
                        @endisset
                        <span>.alert-{{ $color }} con <a href="#" class="alert-link" @click.prevent>enlace</a></span>
                    </div>
                </div>
            @endforeach
        </div>

        <h6 class="f-w-700">Formularios</h6>
        <p class="small text-body-secondary">Haz clic en los campos para ver el anillo de foco; los estados válido e inválido usan success y danger. La casilla <em>Indeterminado</em> representa una selección parcial (por ejemplo, un "seleccionar todo" con solo algunos elementos marcados). Ese estado solo existe en JavaScript y el navegador lo borra al hacer clic, así que aquí se alterna con clic derecho.</p>
        <div class="row g-3 m-b-10">
            <div class="col-md-4">
                <label class="form-label" for="ge-input">Campo de texto</label>
                <input type="text" id="ge-input" class="form-control" placeholder="Enfócame">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="ge-valido">Campo válido</label>
                <input type="text" id="ge-valido" class="form-control is-valid" value="Correcto">
                <div class="valid-feedback">Mensaje de éxito.</div>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="ge-invalido">Campo inválido</label>
                <input type="text" id="ge-invalido" class="form-control is-invalid" value="Incorrecto">
                <div class="invalid-feedback">Mensaje de error.</div>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="ge-select">Selector</label>
                <select id="ge-select" class="form-select">
                    <option>Opción 1</option>
                    <option>Opción 2</option>
                </select>
            </div>
            <div class="col-md-4">
                <span class="form-label d-block">Casillas, radios y switch</span>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="checkbox" id="ge-check" checked>
                    <label class="form-check-label" for="ge-check">Check</label>
                </div>
                <div class="form-check form-check-inline" title="Clic derecho: alternar estado indeterminado" x-data @contextmenu.prevent="$refs.casilla.indeterminate = !$refs.casilla.indeterminate">
                    <input class="form-check-input" type="checkbox" id="ge-indeterminado" x-ref="casilla" x-init="$el.indeterminate = true">
                    <label class="form-check-label" for="ge-indeterminado">Indeterminado</label>
                </div>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="ge-radio" id="ge-radio" checked>
                    <label class="form-check-label" for="ge-radio">Radio</label>
                </div>
                <div class="form-check form-switch form-check-inline">
                    <input class="form-check-input" type="checkbox" role="switch" id="ge-switch" checked>
                    <label class="form-check-label" for="ge-switch">Switch</label>
                </div>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="ge-range">Rango</label>
                <input type="range" id="ge-range" class="form-range">
            </div>
        </div>

        <h6 class="f-w-700">Navegación, progreso y listas</h6>
        <p class="small text-body-secondary">Haz clic en las pestañas y en los elementos de la lista: el estado activo se mueve con el color primario y su texto de contraste. Cada pestaña muestra su panel y ajusta la barra de progreso. La paginación se prueba en la tabla de la sección 7.</p>
        <div class="row g-3 m-b-10" x-data="{ pestana: 1, elemento: 1 }">
            <div class="col-md-6">
                <ul class="nav nav-pills m-b-10" role="tablist">
                    @foreach ([1 => 'Primera', 2 => 'Segunda', 3 => 'Tercera'] as $numero => $nombre)
                        <li class="nav-item" role="presentation">
                            <button type="button" class="nav-link" role="tab" :class="{ 'active': pestana === {{ $numero }} }" :aria-selected="pestana === {{ $numero }}" @click="pestana = {{ $numero }}">{{ $nombre }}</button>
                        </li>
                    @endforeach
                </ul>
                <div class="border rounded p-10 m-b-10 small">
                    <div x-show="pestana === 1">Panel de la primera pestaña.</div>
                    <div x-show="pestana === 2" style="display: none">Panel de la segunda pestaña.</div>
                    <div x-show="pestana === 3" style="display: none">Panel de la tercera pestaña.</div>
                </div>
                <div class="progress m-b-10" role="progressbar" aria-label="Progreso por pestaña" aria-valuemin="0" aria-valuemax="100" :aria-valuenow="pestana * 33">
                    <div class="progress-bar" :style="`width: ${pestana * 33 + 1}%`" x-text="`${pestana * 33 + 1}%`" style="width: 34%">34%</div>
                </div>
                <div class="progress" role="progressbar" aria-label="Progreso animado" aria-valuenow="40" aria-valuemin="0" aria-valuemax="100">
                    <div class="progress-bar progress-bar-striped progress-bar-animated bg-success" style="width: 40%"></div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="list-group">
                    @foreach ([1 => 'Primer elemento', 2 => 'Segundo elemento', 3 => 'Tercer elemento'] as $numero => $nombre)
                        <button type="button" class="list-group-item list-group-item-action" :class="{ 'active': elemento === {{ $numero }} }" @click="elemento = {{ $numero }}">{{ $nombre }}</button>
                    @endforeach
                </div>
            </div>
        </div>

        <h6 class="f-w-700">Variantes de lista</h6>
        <p class="small text-body-secondary"><code>.list-group-item-*</code> con hover propio de cada color.</p>
        <div class="row g-2 m-b-10">
            @foreach ($colores as $color)
                <div class="col-md-6 col-xl-3" wire:key="lista-{{ $color }}">
                    <div class="list-group">
                        <a href="#" class="list-group-item list-group-item-action list-group-item-{{ $color }}" @click.prevent>.list-group-item-{{ $color }}</a>
                    </div>
                </div>
            @endforeach
        </div>

        <h6 class="f-w-700">Variantes de tabla</h6>
        <p class="small text-body-secondary"><code>.table-*</code> en filas, con <code>.table-striped</code> y <code>.table-hover</code>; los tonos se adaptan al tema.</p>
        <div class="table-responsive m-b-20">
            <table class="table table-sm table-striped table-hover mb-0">
                <thead>
                    <tr>
                        <th>Clase</th>
                        <th>Columna</th>
                        <th>Columna</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($colores as $color)
                        <tr class="table-{{ $color }}" wire:key="fila-{{ $color }}">
                            <td><code>.table-{{ $color }}</code></td>
                            <td>Contenido</td>
                            <td>Contenido</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <hr>

        {{-- 4. Utilidades visuales --}}
        <h4 class="f-w-700">4. Utilidades visuales</h4>
        <p class="small text-body-secondary">Atajos de <code>app.css</code> cuyo efecto no es solo un ajuste de píxeles.</p>

        <h6 class="f-w-700">Decoración de texto</h6>
        <p class="small text-body-secondary">Las clases de línea se combinan con las de estilo.</p>
        <div class="d-flex flex-wrap gap-4 m-b-20">
            <span class="text-underline">.text-underline</span>
            <span class="text-overline">.text-overline</span>
            <span class="text-strikethrough">.text-strikethrough</span>
            <span class="text-underline text-dashed">.text-dashed</span>
            <span class="text-underline text-dotted">.text-dotted</span>
            <span class="text-underline text-double">.text-double</span>
            <span class="text-underline text-wavy">.text-wavy</span>
            <a href="#" class="text-none" @click.prevent>enlace con .text-none</a>
            <span class="f-s-italic">.f-s-italic</span>
        </div>

        <h6 class="f-w-700">Bordes y esquinas</h6>
        <p class="small text-body-secondary">La línea de <code>.border*</code> es negra al 20 % en tema claro y blanca al 20 % en oscuro. Las clases <code>-0</code> deben anular la línea o la esquina indicada.</p>
        <div class="d-flex flex-wrap gap-3 m-b-20">
            <div class="border p-10">.border</div>
            <div class="border border-top-0 p-10">.border.border-top-0</div>
            <div class="border border-end-0 p-10">.border.border-end-0</div>
            <div class="border-left border-right p-10">.border-left.border-right</div>
            <div class="bg-secondary bg-opacity-25 rounded p-10">.rounded</div>
            <div class="bg-secondary bg-opacity-25 rounded rounded-top-0 p-10">.rounded.rounded-top-0</div>
            <div class="bg-secondary bg-opacity-25 rounded-left p-10">.rounded-left</div>
            <div class="bg-secondary bg-opacity-25 rounded-top-right p-10">.rounded-top-right</div>
            <div class="bg-secondary bg-opacity-25 rounded-pill p-x-15 p-y-10">.rounded-pill</div>
        </div>

        <h6 class="f-w-700">Posición en esquinas</h6>
        <p class="small text-body-secondary">Las clases <code>top/mid/bottom-l/r-*</code> colocan el elemento en una esquina del contenedor con <code>.p-relative</code>.</p>
        <div class="p-relative border rounded m-b-20" style="height: 140px">
            <span class="top-l-10 badge text-bg-primary">.top-l-10</span>
            <span class="top-r-10 badge text-bg-primary">.top-r-10</span>
            <span class="mid-l-15 badge text-bg-secondary">.mid-l-15</span>
            <span class="mid-r-15 badge text-bg-secondary">.mid-r-15</span>
            <span class="bottom-l-20 badge text-bg-tertiary">.bottom-l-20</span>
            <span class="bottom-r-20 badge text-bg-tertiary">.bottom-r-20</span>
        </div>

        <h6 class="f-w-700">Cursores e interacción</h6>
        <p class="small text-body-secondary">Pasa el puntero sobre cada etiqueta. El botón con <code>.no-events</code> no debe responder.</p>
        <div class="d-flex flex-wrap gap-2 align-items-center m-b-20">
            <span class="badge text-bg-light-gray link">.link</span>
            <span class="badge text-bg-light-gray hint">.hint</span>
            <span class="badge text-bg-light-gray forbidden">.forbidden</span>
            <span class="badge text-bg-light-gray grab">.grab</span>
            <span class="badge text-bg-light-gray cursor-default">.cursor-default</span>
            <button type="button" class="btn btn-sm btn-outline-danger no-events" onclick="alert('No debería verse')">.no-events</button>
            <iconify-icon icon="mdi:arrow-right" class="rotate-90 f-20" title=".rotate-90"></iconify-icon>
            <span class="small">← .rotate-90</span>
        </div>

        <h6 class="f-w-700">Listas y lectores de pantalla</h6>
        <p class="small text-body-secondary">Marcadores de lista con <code>ul.disc</code>, <code>ul.circle</code> y <code>ul.square</code>. El texto con <code>.sr-only</code> no se ve, pero lo leen los lectores de pantalla.</p>
        <div class="row m-b-20">
            <div class="col-4"><ul class="disc mb-0"><li>disc</li><li>disc</li></ul></div>
            <div class="col-4"><ul class="circle mb-0"><li>circle</li><li>circle</li></ul></div>
            <div class="col-4"><ul class="square mb-0"><li>square</li><li>square</li></ul></div>
            <div class="col-12 small">Aquí hay un texto oculto: [<span class="sr-only">texto solo para lectores de pantalla</span>]</div>
        </div>
        <hr>

        {{-- 5. Animaciones --}}
        <h4 class="f-w-700">5. Animaciones</h4>
        <p class="small text-body-secondary">Clases <code>.animate-*</code>. Con la reducción de movimiento activada en el sistema, todas se detienen salvo <code>.animate-spin</code>.</p>
        <div class="row g-4 text-center align-items-end m-b-20">
            <div class="col-6 col-md-3 col-xl">
                <iconify-icon icon="mdi:heart" class="animate-heartbeat text-danger f-40"></iconify-icon>
                <div class="small">.animate-heartbeat</div>
            </div>
            <div class="col-6 col-md-3 col-xl">
                <iconify-icon icon="mdi:loading" class="animate-spin text-primary f-40"></iconify-icon>
                <div class="small">.animate-spin</div>
            </div>
            <div class="col-6 col-md-3 col-xl">
                <iconify-icon icon="mdi:arrow-down-bold" class="animate-bounce text-info f-40"></iconify-icon>
                <div class="small">.animate-bounce</div>
            </div>
            <div class="col-6 col-md-3 col-xl">
                <iconify-icon icon="mdi:circle" class="animate-pulse text-success f-40"></iconify-icon>
                <div class="small">.animate-pulse</div>
            </div>
            <div class="col-6 col-md-3 col-xl">
                <span class="p-relative d-inline-block" style="width: 40px; height: 40px">
                    <span class="p-absolute inset-0 rounded-circle bg-warning animate-ping"></span>
                    <span class="p-absolute inset-0 rounded-circle bg-warning"></span>
                </span>
                <div class="small">.animate-ping</div>
            </div>
            <div class="col-6 col-md-3 col-xl">
                <div class="animate-heartbeat-card">
                    <div class="card p-10 small">.animate-heartbeat-card</div>
                </div>
            </div>
            <div class="col-6 col-md-3 col-xl">
                <div class="animate-bounce-card">
                    <div class="card p-10 small">.animate-bounce-card</div>
                </div>
            </div>
        </div>
        <hr>

        {{-- 6. Componentes propios --}}
        <h4 class="f-w-700">6. Componentes propios</h4>
        <p class="small text-body-secondary">El cambio de tema se prueba con el botón flotante de la esquina inferior izquierda o con el de la tarjeta superior. Cualquier elemento con <code>[data-theme-toggle]</code> funciona como interruptor y muestra el ícono del tema al que cambiaría.</p>

        <h6 class="f-w-700">Contraseña con botón de visibilidad</h6>
        <p class="small text-body-secondary">Escribe algo y pulsa el ícono del ojo para alternar entre texto oculto y visible (<code>.input-password</code> y <code>button.toggle-password</code>).</p>
        <div class="row m-b-20">
            <div class="col-md-6" x-data="{ type: 'password' }">
                <div class="input-group">
                    <div class="input-group-text px-2">
                        <iconify-icon icon="mdi:lock"></iconify-icon>
                    </div>
                    <button class="toggle-password hint" type="button" @click="type = type === 'password' ? 'text' : 'password'" title="Mostrar contraseña" aria-label="Mostrar contraseña"></button>
                    <input :type="type" class="form-control input-password" placeholder="************" aria-label="Contraseña de prueba" required>
                </div>
            </div>
        </div>

        <h6 class="f-w-700">Calificación con estrellas</h6>
        <p class="small text-body-secondary">La primera es interactiva: el hover ilumina las estrellas anteriores y al elegir una se anima. La segunda usa <code>.readonly</code> y la tercera son íconos sueltos con <code>.rated</code>.</p>
        <div class="d-flex flex-wrap gap-5 align-items-center m-b-20">
            <div class="star-rating">
                @for ($i = 5; $i >= 1; $i--)
                    <input type="radio" name="ge-estrellas" id="ge-estrella-{{ $i }}" value="{{ $i }}">
                    <label for="ge-estrella-{{ $i }}" title="{{ $i }} estrellas"><iconify-icon icon="mdi:star"></iconify-icon></label>
                @endfor
            </div>
            <div class="star-rating readonly no-events">
                @for ($i = 5; $i >= 1; $i--)
                    <input type="radio" name="ge-estrellas-lectura" id="ge-lectura-{{ $i }}" value="{{ $i }}" @checked($i === 3) disabled>
                    <label for="ge-lectura-{{ $i }}"><iconify-icon icon="mdi:star"></iconify-icon></label>
                @endfor
            </div>
            <div class="f-20">
                <iconify-icon icon="mdi:star" class="rated"></iconify-icon>
                <iconify-icon icon="mdi:star" class="rated"></iconify-icon>
                <iconify-icon icon="mdi:star" class="text-light-gray"></iconify-icon>
            </div>
        </div>

        <h6 class="f-w-700">Citas</h6>
        <p class="small text-body-secondary"><code>blockquote.quote</code> usa secondary por defecto y cualquier variante con <code>.quote-*</code>. <code>.color-font</code> y <code>.color-black</code> cambian el color del texto.</p>
        <div class="row m-b-10">
            <div class="col-md-6">
                <blockquote class="quote">Cita por defecto (secondary).</blockquote>
                <blockquote class="quote quote-primary color-font">.quote-primary con .color-font</blockquote>
                <blockquote class="quote quote-tertiary color-black">.quote-tertiary con .color-black</blockquote>
            </div>
            <div class="col-md-6">
                <blockquote class="quote quote-success">.quote-success</blockquote>
                <blockquote class="quote quote-alert">.quote-alert</blockquote>
                <blockquote class="quote quote-gray">.quote-gray</blockquote>
            </div>
        </div>

        <h6 class="f-w-700">Insignia de versión</h6>
        <p class="small text-body-secondary"><code>.ver</code> se fija en la esquina inferior derecha de la ventana; actívala para verla.</p>
        <div class="m-b-20" x-data="{ visible: false }">
            <button type="button" class="btn btn-sm btn-outline-gray" @click="visible = !visible" x-text="visible ? 'Ocultar .ver' : 'Mostrar .ver'"></button>
            <span class="ver" x-show="visible" style="display: none">v1.0.1</span>
        </div>
        <hr>

        {{-- 7. Buscador y tabla --}}
        <h4 class="f-w-700">7. Buscador y tabla</h4>
        <p class="small text-body-secondary">El campo <code>.search-input</code> muestra la lupa, el botón de limpiar del navegador y el indicador <code>.end-throbber</code> mientras busca. Filtra usuarios por nombre, correo o documento; la paginación usa el color primario.</p>
        <div class="p-relative m-b-10">
            <input type="search" class="form-control search-input" placeholder="Buscar usuarios..." aria-label="Buscar usuarios" wire:model.live.debounce.400ms="buscar">
            <div class="end-throbber spinner-border spinner-border-sm text-primary" role="status" wire:loading wire:target="buscar">
                <span class="sr-only">Buscando...</span>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Correo</th>
                        <th>Documento</th>
                        <th>Rol</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($usuarios as $usuario)
                        <tr wire:key="usuario-{{ $usuario->id }}">
                            <td>{{ $usuario->nombre }}</td>
                            <td>{{ $usuario->email }}</td>
                            <td>{{ $usuario->documento }}</td>
                            <td>{{ $usuario->role?->role }}</td>
                            <td><span class="badge {{ $usuario->estado === 'Activo' ? 'text-bg-success' : 'text-bg-gray' }}">{{ $usuario->estado }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-body-secondary">No hay usuarios que coincidan con la búsqueda.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $usuarios->links() }}

    </div>

    {{-- Interruptor de tema flotante: queda visible en cualquier posición del scroll --}}
    <button type="button" data-theme-toggle class="btn btn-info rounded-circle shadow position-fixed bottom-0 start-0 m-3 z-3 d-flex align-items-center justify-content-center f-24" style="width: 52px; height: 52px" title="Cambiar tema" aria-label="Cambiar tema">
        <iconify-icon class="dark-mode" icon="mdi:lightbulb"></iconify-icon>
        <iconify-icon class="light-mode" icon="mdi:lightbulb-outline"></iconify-icon>
    </button>
</div>