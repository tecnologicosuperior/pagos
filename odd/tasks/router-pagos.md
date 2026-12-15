# Router de pagos

Router institucional que recibe webhooks de proveedores de pago (hoy Paymentez) y reenvía un evento propio, firmado con HMAC, a PoliSoft y Diplomados.
Cada institución tiene su propia instalación (pagos.politecnicoaltonivel…, pagos.tecnologicosuperior…, pagos.politecnicosuperior…); no hay multi-tenancy en runtime.

## Specs

- **S1** — Router multi-proveedor: "la idea es que este proyecto sea un router de pagos de diferentes proveedores de pagos en línea, en este momento solo tenemos Paymentez, pero después agregaremos FactusPay y quizás otro". Agregar un proveedor = agregar un servicio que valide y normalice su webhook, sin tocar el reenvío.
- **S2** — Entrada por webhooks: "A este proyecto le llegaran notificaciones de webhooks de los proveedores en esta primera etapa". Endpoint Paymentez `POST /webhooks/paymentez`, sin CSRF, valida `transaction.stoken` = `md5("{transaction.id}_{app_code}_{user.id}_{app_key}")` con credenciales SERVER y CLIENT (como el borrador), con `hash_equals`. Firma inválida o cuerpo malformado → 401/422 sin reenviar. Cada notificación válida se guarda antes de reenviarse.
- **S3** — Reenvío: "al ser el router reciba los pagos y los envie a las demás plataformas que necesitan esas notificaciones, en este momento PoliSoft, Diplomados", "Que están en diferentes dominios/servidores". Destino por prefijo de `dev_reference` (texto antes del primer `-`): `1` → Diplomados; `9` y `10` → PoliSoft; configurable por `.env`. Prefijo sin destino → se guarda y no se reenvía.
- **S4** — Instalación por institución: "habrán 3 instalaciones de este proyecto en cada institución … pagos.politencicoaltonivel..... pagos.tecnologicosuperior... pagos.politecnicosuperior...". Credenciales, destinos y secretos salen del `.env` de cada instalación; el evento incluye `config('institucion.id')`.
- **S5** — Formato a: los destinos reciben un evento propio del router firmado con HMAC ("Me gusta el formato a de lo que recibirían los destidnos con el hmac"). Contrato v1:
  - `POST` JSON al destino con headers `X-Pagos-Evento` (uuid del evento), `X-Pagos-Timestamp` (unix), `X-Pagos-Firma: sha256=<hex>` donde hex = `hash_hmac('sha256', "{timestamp}.{cuerpo}", secreto_destino)`.
  - Cuerpo: `{ version: 1, evento, institucion, proveedor, transaccion: { id, referencia, estado, estado_proveedor, detalle_estado_proveedor, monto, metodo_pago, codigo_autorizacion }, usuario: { id, email }, datos_proveedor }`.
  - `estado` ∈ `aprobado|pendiente|cancelado|rechazado|expirado|reembolsado|desconocido`. Paymentez: 0 pendiente, 1 aprobado, 2 cancelado (con `status_detail` 7 → reembolsado), 4 rechazado, 5 expirado; otro → desconocido.
- **S6** — Todos los estados se reenvían ("Todos los estados").
- **S7** — Entrega confiable: el reenvío va por cola con reintentos y espera creciente; cada intento registra código HTTP y respuesta; un 2xx marca la entrega como entregada. Notificación duplicada (mismo proveedor, transacción, estado y detalle) → 200 sin crear otra entrega.
- **S8** — Consulta y reenvío manual de notificaciones/entregas desde el panel (rol administrador).
- **S9** — Alcance: "primero hagamos toda la implementación de este proyecto, luego adaptamos los otros 2". PoliSoft y Diplomados no se tocan en esta feature; se documenta el contrato S5 para adaptarlos.

## Tasks

- [x] **T1** (S1-S5) Config `config/pagos.php` + migraciones/modelos `notificaciones` y `entregas` — inline — commit: aee8eea
- [x] **T2** (S1, S2, S5, S6, S7) Webhook Paymentez: ruta, validación, normalización, guardado e idempotencia — inline — commit: aee8eea
- [x] **T3** (S3, S5, S7) Enrutamiento por prefijo + job de entrega firmada con reintentos — inline — commit: aee8eea
- [x] **T4** (S8) Panel Livewire: listado, detalle y reenvío manual — worker — commit: (ver L10)
- [x] **T5** (S5, S9) Documentación del contrato para destinos, `.env.example`, CHANGELOG — inline — commit: (ver L9)
- [x] **T6** (S3, S8) Evitar intentos duplicados cuando se reenvía una entrega con un reintento programado — inline — commit: (ver L13)

## Log

- **L1** (solicitud original): "Vamos a iniciar ahora sí, la idea es que este proyecto sea un router de pagos de diferentes proveedores de pagos en línea, en este momento solo tenemos Paymentez, pero después agregaremos FactusPay y quizás otro. A este proyecto le llegaran notificaciones de webhooks de los proveedores en esta primera etapa, más adelante quizás puede generar enlaces de pago o tener un checkout. La idea es que al ser el router reciba los pagos y los envie a las demás plataformas que necesitan esas notificaciones, en este momento PoliSoft Diplomados Que están en diferentes dominios/servidores. Recuerda que el proyecto es una especie de tenant para 3 instituciones. En el computador en herd/polisoft y herd/diplomados tienes los proyectos que deben recibir las confirmaciones de pago y como funcionan actualmente con Paymentez. Acabé de agregar una carpeta llamada /estudiantes al proyecto, ignorala. En esta carpeta está el borrador del router actual, está dentro de una carpeta llamda /pagos. Realiza una revisión y propuesta de cómo podemos abordar el proyecto"
- **L2** (corrección del usuario): "Una observación, habrán 3 instalaciones de este proyecto en cada institución, no es que este proyecto vaya a recibir las notificacione, no. habrá un pagos.politencicoaltonivel..... pagos.tecnologicosuperior... pagos.politecnicosuperior... así que el problema que planteas o la propuesta no hace falta. Me gusta el formato a de lo que recibirían los destidnos con el hmac. Como se identifican las institucioens ya lo expliqué. Todos los estados. Lo puede hacer yo mismo, pero primaro hagamos toda la implementación de este proyecto, luego adaptamos los otros 2"
- **L3** (evidencia): exploración del borrador `estudiantes/pagos` (sin auth al reenviar, 203 en firma inválida, sin persistencia), PoliSoft (`POST /confirmar-pago`, `user.id`=estudiante) y Diplomados (`POST /pagos/confirmar`, `user.id`=inscripción, tests esperan 401/422/200).
- **L4** (decisión técnica): mapeo `status=2` + `status_detail=7` → `reembolsado` según la documentación de Paymentez; verificar con un webhook real de devolución.
- **L5** (petición del usuario): "Pues ignorala en el gitignore" → `/estudiantes` añadido a `.gitignore`.
- **L6** (petición del usuario): "Además me gustaría los nombre de las tablas de la base de datos en español. Apoyate de las skills de laravel boosts" → tablas `notificaciones`/`entregas`, columna `payload` → `contenido`; job con `WithoutOverlapping`, `$timeout` y `failed()` según `laravel-best-practices/rules/queue-jobs.md`.
- **L7** (evidencia): T1–T3 en commit aee8eea (896 líneas, por encima del corte de ~400; tareas acopladas). 21 tests Pest en verde. Pendiente: verificación independiente (Risk item 2: validación de firma y HMAC).
- **L8** (verificación independiente, solo lectura estática): defectos corregidos — campos no escalares (`user.id`, `status`, `status_detail`, `payment_method_type`) daban 500 → ahora 422; destino sin URL/secreto ya no envía sin firma (marca `Fallida`). Agregados tests de credenciales vacías, cuerpo no JSON, `user.id` numérico y secuencia de esperas. 30 tests en verde. Revisión nativa bloqueada: falta modelo para `review-risk` en models.json.
- **L9** (evidencia): T5 — contrato v1 y variables en README, entradas en CHANGELOG. `.env.example` bloqueado por la política de seguridad del harness: el usuario debe agregar las variables a mano.
- **L10** (evidencia): T4 — panel Livewire role:2 (`/notificaciones`, `/notificaciones/{notificacion}`), reenvío manual con verificación de administrador. 41 tests en verde (verificado por el padre). Riesgo conocido: un reenvío con un reintento ya programado puede generar intentos duplicados; los destinos deben ser idempotentes por `X-Pagos-Evento`.
- **L11** (revisión nativa review-858c4f64befa3e25 aprobada; usuario): "R1 Dejemoslo así tal cuál de momento / R2 Hazlo" → el `stoken` se elimina de `contenido` y `datos_proveedor`.
- **L12** (usuario): "Si, agregalo así ... O te gustaría tener las IPs en base de datos" → filtro de IPs en `.env` (`PAYMENTEZ_IPS`, CIDR, vacío = sin filtro), middleware `ip.proveedor:paymentez`, 403 + log. 46 tests verdes.
- **L13** (usuario: "Dale"): se cierra el riesgo de L10. Columna `entregas.ronda` (migración editada; la base se reconstruye): el reenvío manual abre una ronda nueva con la fila bloqueada, el job guarda su ronda y termina sin enviar si ya no es la vigente; registra el resultado y `failed()` solo si la ronda sigue vigente. El bloqueo por entrega reprograma (30 s) en lugar de descartar, con `tries = intentos + 3`. Riesgo: item 4 (concurrencia). Tests en rojo y luego en verde (87).
