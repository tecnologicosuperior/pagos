<a name="changelog-top"></a>

# Changelog

## Unreleased

- **Pagos**: Formulario público `/pagar` para generar enlaces de pago de conceptos abiertos en Paymentez, igual que en PoliSoft, con límite de 5 enlaces por minuto por IP y sin registrar los enlaces. Requiere la variable `PAYMENTEZ_URL`.
- **Pagos**: Páginas públicas de retorno de Paymentez para pago exitoso, fallido, pendiente y en revisión (`/pagar/exito`, `/pagar/fallo`, `/pagar/pendiente` y `/pagar/revision`).
- **[⚠️ breaking]** **Entregas**: Prefijo por defecto de `POLISOFT_WEBHOOK_PREFIJOS` reducido a `9`; las confirmaciones con prefijo `10` (enlaces de pago libres) ya no se reenvían a PoliSoft y solo quedan en el panel de notificaciones.
- **Colas**: Ejecución programada del worker de colas cada minuto (`queue:work --stop-when-empty`), sin solaparse y en segundo plano, igual que en PoliSoft.
- **[📦 deps]** Actualización de los paquetes de Symfony a la 8.2.2 por avisos de seguridad (http-foundation, http-kernel, mime y otros).
- **[⚠️ breaking]** **Entregas**: Cambio de nombre de las variables de entorno de los destinos: `DESTINO_DIPLOMADOS_*` y `DESTINO_POLISOFT_*` pasan a `DIPLOMADOS_WEBHOOK_*` y `POLISOFT_WEBHOOK_*`, y `_SECRETO` pasa a `_SECRET`.
- **Hashids**: Lectura de la sal y la longitud desde `config('app.hashids.*')` en lugar de `env()`, para que funcionen con la configuración en caché.

<hr>

## v0.1.0 | <small>2026-12-14</small>

### ✨ New Features
- **Notificaciones**: Control de notificaciones duplicadas por transacción, estado y detalle.
- **Ingreso**: Bienvenida al ingresar mediante un toast de SweetAlert en el listado de notificaciones.

#### Webhooks
- Recepción de webhooks de Paymentez con validación del `stoken` (credenciales SERVER y CLIENT) y registro de cada notificación.
- Rechazo de webhooks malformados, incluidos campos no escalares, con respuesta `422`.

#### Entregas
- Reenvío de todos los estados a PoliSoft y Diplomados según el prefijo de la referencia, con evento propio firmado con HMAC-SHA256 y reintentos con espera creciente.
- Bloqueo del envío de eventos a destinos sin URL o secreto configurado.

#### Panel de notificaciones
- Listado de notificaciones con filtros por estado, referencia, transacción y fecha, y filtros de atención (Todas, Con fallas, Pendientes y Al día) con conteo y filas coloreadas según la peor entrega.
- Detalle de la notificación en dos columnas, con el estado de cada entrega, sus intentos y el contenido recibido y reenviado en pestañas con opción de copiar.
- Reenvío manual de entregas con confirmación de SweetAlert.

### 🛠️ Tweaks & Improvements
- **Ingreso**: Listado de notificaciones como vista principal tras iniciar sesión, con acceso exclusivo para el rol Administrador.
- **[📦 deps]** **Alertas**: SweetAlert2 instalado por npm y alertas disparadas desde los componentes de Livewire mediante eventos.
- **Guía de estilos**: Ruta `/dashboard` renombrada a `/guia-estilos` y eliminación de la vista de bienvenida y de la ruta `/inicio`.
- **[⚠️ breaking]** **Roles**: Administrador (id 1) como único rol del software; eliminación de los roles Estudiante y Colaborador, del cambio de rol, de `roles_permitidos` y de las directivas Blade por rol. Requiere reconstruir la base de datos (`migrate:fresh --seed`).

### 🐛 Bug Fixes
#### Entregas
- Descarte de los reintentos ya programados al reenviar manualmente una entrega, sin enviar intentos duplicados al destino. Requiere la nueva columna `ronda` de `entregas` (`migrate:fresh --seed`).
- Límite de reintentos por plazo en lugar de por número de intentos de la cola, para que los envíos simultáneos de una misma entrega no la agoten antes de tiempo.
- Límite de tres errores inesperados por envío, con una espera de 60 segundos entre ellos.

### 💄 Styling
- **Interfaz**: Estilo de la plantilla DreamsPOS en el inicio de sesión dividido con ilustración, la barra superior, los componentes de formulario y las vistas del panel de notificaciones, con iconos alineados al texto en botones y barra superior.

### 🛡️ Security
- **Panel de notificaciones**: Revalidación del rol de administrador en cada petición de Livewire del listado y del detalle.

#### Webhooks
- Filtro opcional de IPs y rangos CIDR por proveedor (`PAYMENTEZ_IPS`).
- Exclusión del `stoken` de Paymentez del contenido almacenado y reenviado.

### 📑 Documentation
- **Documentación**: Contrato del evento v1 y variables de entorno en el README.
- **Reglas de IA**: Mensajes de commit en español y vistas con un único rol de administrador.

<div align="right">

[![](https://img.shields.io/badge/-BACK_TO_TOP-151515?style=flat-square)](#changelog-top)

</div>

**Full Changelog**: https://github.com/tecnologicosuperior/pagos/commits/v0.1.0

<hr>
