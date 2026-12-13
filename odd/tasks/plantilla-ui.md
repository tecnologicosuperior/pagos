# plantilla-ui

Adaptar el estilo de la plantilla DreamsPOS (`./plantilla`, ignorada en Git) al login, a `/notificaciones` y a `/notificaciones/{id}`,
portando a `resources/css/app.css` solo el CSS necesario, y portar los componentes de formulario de PoliSoft.

## Especificaciones

- S1: "Revisa esa carpeta, para adaptarla al este proyecto para las vista de /notificaciones y notificacion También el login."
- S2: "Trata de ajustar los assets solamente los necesarios para tener un proyecto equilibriado." Decisión: portar a mano a `resources/css/app.css` solo los estilos necesarios; sin dependencias nuevas, sin copiar CSS, JS ni fuentes de la plantilla y sin la CDN de Google Fonts.
- S3: Decisión de layout: "Sí, barra superior simple": logo de la institución, interruptor de tema oscuro y botón de cerrar sesión.
- S4: "Organiza también los componentes de formulario, PoliSoft los tiene creados, revisa." Decisión: portar `input`, `select`, `textarea` y `check` a `resources/views/components/form/`, adaptados a iconify (`icon="mdi:*"`) y a `form-select`.
- S5: El comportamiento existente (filtros, paginación, reenvío, POST del login y los tests de `tests/Feature/PanelNotificacionesTest.php`) sigue funcionando.
- S6: Implementar en el stack real el diseño elegido `design/notificaciones-tabla/04-filas-contextuales.html` ("Filas contextuales"): filas teñidas por la peor entrega (alguna Fallida → peligro; si no, alguna Pendiente → advertencia), columna "Atención" con icono y texto (no solo color) y botones de filtro Todas / Con fallas / Pendientes / Al día que filtran en el servidor, con los tokens de `app.css`; sin copiar el HTML del diseño.
- S7: Implementar en el stack real el diseño elegido `design/notificacion-detalle/02-dos-columnas.html` ("Dos columnas") para `/notificaciones/{id}`: columna izquierda con resumen y una tarjeta por destino (borde por estado, cifras, respuesta, Reenviar); columna derecha con panel fijo de JSON, pestañas Recibido/Reenviado y copia; una sola columna por debajo de 1100 px. Comentarios del usuario: "Es posible que los destinos siempre sean en inicial mayúscula" y "Lo mismo acá, en todos los lugares donde aparezca." (también el proveedor "paymentez"); solo en lo que se muestra, sin cambiar los valores guardados ni los JSON.
- S8: "Utiliza swalalert al igual que PoliSoft, con dispatch desde el componente de Livewire al script del componente." Los avisos y la confirmación de reenvío usan SweetAlert2 con el patrón de PoliSoft: el componente Livewire hace `$this->dispatch(...)` y el script del componente (`<componente>.js` o `@script`) lo escucha y muestra el Swal.
- S9: "Adicionalmente cuando se ingres al software la vista principal ya debe ser /notificaciones". Decisión: solo el administrador (rol 2) puede ingresar; los roles Estudiante (1) y Colaborador (3) son rechazados en el login con un mensaje. Se eliminan `/inicio` y `SampleController`.
- S10: "Eliminar el componente de welcome.php".
- S11: "En la carpeta de /admin dejar solo el componente que actualmente es dashboard pero agregando el nombre de guia-estilos.blade.php  y en la raiz de views dejar /notificaciones y /notificacion". Decisiones: `admin/` queda con `guia-estilos.blade.php` (el actual dashboard) y `admin/⚡guia-estilos`, con la ruta `/dashboard` renombrada a `/guia-estilos`; `/notificaciones` y `/notificacion` pasan a ser componentes Livewire de página completa en `resources/views/⚡notificaciones` y `resources/views/⚡notificacion` (`Route::livewire`), y se eliminan `panel-notificacion(es).blade.php` y `PanelController`.
- S12: "El único roll que tiene el software es administrador, elimina los demás y realiza los ajustes necesarios." Decisiones: se conserva el concepto de rol con un único registro, Administrador (id 2), y el middleware `role:2`; se eliminan los roles Usuario (1) y Colaborador (3), `cambiarRole`, `roles_permitidos`, las directivas `@estudiante`/`@colaborador` y los métodos ligados a esos roles. La base de datos se puede reconstruir: se editan las migraciones y el seeder base (`migrate:fresh --seed`), sin migración nueva.

## Tareas

- T1 (S4) componentes de formulario — en línea — ff17ec6
- T2 (S2, S3) port de CSS a `app.css` y barra superior — en línea — ff17ec6
- T3 (S1, S4, S5) vista de login — en línea — ff17ec6, 1b99ae8
- T4 (S1, S4, S5) vistas de notificaciones y notificación — en línea — ff17ec6
- T5 (S5) tests, pint y build — en línea — ff17ec6 (50 tests en verde, build correcto)
- T6 (S1, S5, S6) implementar el diseño 04-filas-contextuales en `/notificaciones` — subagente — a6eb178 (54 tests en verde)
- T7 (S1, S5, S7) implementar el diseño 02-dos-columnas en `/notificaciones/{id}` — subagente — d8cefc1 (59 tests en verde)
- T8 (S5, S8-S11) SweetAlert con dispatch, ingreso solo de administrador a /notificaciones, eliminar welcome, reorganizar vistas — subagente — ee407a3 (77 tests en verde)
- T9 (S5, S12) dejar Administrador como único rol — subagente — 1c6ba64 (80 tests en verde)

## Bitácora

- L1: "Revisa esa carpeta, para adaptarla al este proyecto para las vista de /notificaciones y notificacion También el login. Trata de ajustar los assets solamente los necesarios para tener un proyecto equilibriado. Organiza también los componentes de formulario, PoliSoft los tiene creados, revisa."
- L2: Respuestas del usuario: estilos = portar a mano a `app.css`; layout = barra superior simple; componentes de formulario = input, select, textarea y check.
- L3: Corte de entrega: ff17ec6 (727+/359-). Se eliminó `stars.css` (solo lo usaba el login). Revisión visual en el navegador pendiente por parte del usuario.
- L4: Usuario: "utiliza este estilo de login de la plantilla" (captura de signin-2: formulario a la izquierda, ilustración a la derecha). Hecho en 1b99ae8.
- L5: Usuario: "Será posible re escribir todos los commits a español y de ahora en adelante hacerlo así". Se reescribieron los 8 commits sin publicar de `dev-diego` (respaldo en la rama `respaldo/dev-diego-commits-en`) y se agregó la regla `.ai/rules/commits.md`.
- L6: Usuario: "Utiliza alguno de estos formatos de tabla para las notificaciones. Crea algunos diseños y muestramelos" (`plantilla/tables-basic.html`). Diseños en `design/notificaciones-tabla/`: 01-cabecera-clara-hover, 02-rayada-compacta, 03-bordeada-primaria y 04-filas-contextuales (sistema de diseño sincronizado en `design/system.md` y `design/system.html`).
- L7: Encargo de diseño: implementar `design/notificaciones-tabla/04-filas-contextuales.html` (elegido); 01, 02 y 03 quedan como alternativas. Registrado como T6.
- L8: T6 implementada por el subagente; el padre alineó "Al día" con el diseño: las notificaciones sin entregas (Sin destino) solo aparecen en "Todas" (test en rojo y luego en verde). Claves de los filtros: fallas, pendientes, al-dia. Revisión en el navegador pendiente.
- L9: Usuario: "Después realiza propuestas ahora para la vista de la notificación". Diseños en `design/notificacion-detalle/` para `/notificaciones/{id}`: 01-tarjetas-apiladas, 02-dos-columnas y 03-linea-de-tiempo (coherentes con 04-filas-contextuales; selector de escenario Con fallas / Pendiente / Al día / Sin destino).
- L10: Encargo de diseño: implementar `design/notificacion-detalle/02-dos-columnas.html` (elegido); 01 y 03 quedan como alternativas. Los comentarios yfjbza7f y fnm0idfa (inicial mayúscula para destinos y proveedor en todos los lugares donde aparezcan) se aplicaron al diseño. Registrado como T7.
- L11: Usuario: "Recomiendas versionar design y odd? Además me recomiendas hacer la PR una sola o varias PRs?" → decisiones: ignorar `design/` en Git (`odd/` ya se versionaba, así que se conserva) y entregar en 3 PR encadenadas. Commits reordenados (respaldo en `respaldo/dev-diego-antes-de-prs`): `pr/1-webhooks-paymentez` (5c21d7b, 35 tests) → `pr/2-panel-notificaciones` (6aa9ade, 46 tests) → `dev-diego` (54 tests). Hashes de las tareas actualizados.
- L12: Usuario: "Si trauce y suma" → este documento se tradujo al español y se suma a la PR 3.
- L13: T7 implementada por el subagente: dos columnas, panel JSON fijo con pestañas y copia, inicial mayúscula para proveedor y destinos en detalle y listado (solo en pantalla). La lógica de atención se unificó en `Notificacion::formatearAtencion()`. El padre corrigió el trato a usted ("Revise la respuesta y reenvíe."). Revisión en el navegador pendiente.
- L14: Usuario: "Utiliza swalalert al igual que PoliSoft, con dispatch desde el componente de Livewire al script del componente. Adicionalmente cuando se ingres al software la vista principal ya debe ser /notificaciones. Eliminar el componente de welcome.php. En la carpeta de /admin dejar solo el componente que actualmente es dashboard pero agregando el nombre de guia-estilos.blade.php  y en la raiz de views dejar /notificaciones y /notificacion". Respuestas: componentes de página completa; página + componente con ruta /guia-estilos; roles 1 y 3 no pueden ingresar. Riesgo: item 2 (acceso: el login y el middleware de roles cambian) → verificación independiente.
- L15: Usuario aprobó instalar sweetalert2 por npm (el paquete sweetalert2/laravel lo cargaba desde cdn.jsdelivr.net). `window.Swal` se define en `resources/js/app.js`; el paquete lo usa en lugar de la CDN. JS compilado: 104 → 182 kB (52 kB gzip).
- L16: Usuario: "El único roll que tiene el software es administrador, elimina los demás y realiza los ajustes necesarios." Respuestas: conservar solo Administrador (id 2); la base de datos se puede reconstruir. Se canceló la verificación de T8 para verificar T8 y T9 juntos. Riesgo: item 2.
- L17: T9 en 1c6ba64. El padre actualizó la regla de vistas `.ai/rules/views.md` (único rol; `@auth`/`@guest` en lugar de directivas por rol). La base local debe reconstruirse con `migrate:fresh --seed`.
- L18: Verificación independiente de T8+T9 (0bb7387..1c6ba64): S5, S8-S12 cumplidas, sin defectos bloqueantes. Revisión nativa review-a1d1ef3c65667fe5 aprobada con dos avisos: R3-001 (la cadena de confirmación en el navegador solo se prueba por texto; requiere prueba manual) y R3-002 (role_id sin cast). Corregidos en a707ecd: cast `role_id => integer` (test en rojo y luego en verde) y `titleText` en el Swal. Pendientes no bloqueantes: los mensajes flash (`success`, `403`) no se muestran en ninguna vista (previo); el listado no revalida el rol en peticiones Livewire (solo lectura).
