# [Pagos](https://github.com/tecnologicosuperior/pagos)

![Logo](https://github.com/tecnologicosuperior/base/blob/master/public/assets/logos/logo-TS-inv.png?raw=true)

Plataforma de pagos institucional integrada con Paymentez. Funciona como enrutador de pagos: recibe las solicitudes de cobro, procesa las transacciones en la pasarela y redirige a los usuarios a la plataforma de diplomados o a PoliSoft, según el origen del pago.

Áreas: Contabilidad.

Fecha de Creación: 2026-12-11



## Documentación

La documentación referente en específico a este proyecto se puede encontrar en los siguientes espacios:
- [Inserta Aquí la Documentación del Proyecto <-](#)

Los lineamientos a seguir durante la totalidad del desarrollo de software institucional se pueden encontrar en los siguientes espacios:
- [Manual de Estilo](https://docs.google.com/document/d/1I5s__GKQ-k6_h_Urm6ufyiMI-rFq5o-l/edit?usp=sharing&ouid=100839685993698893290&rtpof=true&sd=true)
- [Proceso de Creación de Software](https://docs.google.com/document/d/1pPcI6L4nMzGmv8JlKrElBD4WXPVeAmVq/edit?usp=sharing&ouid=100839685993698893290&rtpof=true&sd=true)



## Funcionamiento del router

Cada institución tiene su propia instalación (`INSTITUCION_ID`). El router:

1. Recibe el webhook del proveedor (`POST /webhooks/paymentez`) y valida su firma (`stoken` con las credenciales SERVER o CLIENT).
2. Guarda la notificación en `notificaciones`; una notificación repetida (misma transacción, estado y detalle) responde `200` sin reenviarse.
3. Elige los destinos por el prefijo de la referencia (texto antes del primer `-`) y crea una fila en `entregas` por destino.
4. Envía por cola el evento firmado y reintenta con espera creciente (60 s, 5 min, 15 min, 30 min, 1 h, 2 h y luego cada 6 h) hasta `PAGOS_ENTREGA_INTENTOS`; después la entrega queda `Fallida`.

Respuestas al proveedor: `200 {"status":"ok"}`, `200 {"status":"duplicado"}`, `401` firma inválida, `403` IP no permitida, `422` webhook malformado.

Si el servidor está detrás de un proxy, CDN o balanceador, configura sus IPs como *trusted proxies*; de lo contrario el filtro verá la IP del proxy.

Requiere `QUEUE_CONNECTION` distinto de `sync` y el programador de tareas de Laravel en el cron del servidor, que cada minuto ejecuta el worker de colas (`queue:work --stop-when-empty --max-time=50 --memory=512 --timeout=85 --tries=1`, sin solaparse y en segundo plano, igual que PoliSoft):

```
* * * * * cd /ruta/al/proyecto && php artisan schedule:run >> /dev/null 2>&1
```

### Variables de entorno

| Variable | Uso |
| --- | --- |
| `PAYMENTEZ_SERVER_APP_CODE`, `PAYMENTEZ_SERVER_APP_KEY` | Credenciales SERVER de Paymentez de la institución |
| `PAYMENTEZ_CLIENT_APP_CODE`, `PAYMENTEZ_CLIENT_APP_KEY` | Credenciales CLIENT de Paymentez de la institución |
| `PAYMENTEZ_IPS` | IPs o rangos CIDR de Paymentez separados por coma. Vacío: sin filtro. Una IP no permitida recibe `403` y queda en el log |
| `PAYMENTEZ_URL` | URL de Paymentez para generar enlaces de pago (`linktopay/init_order`), usada por el formulario público `/pagar` |
| `DIPLOMADOS_WEBHOOK_URL`, `DIPLOMADOS_WEBHOOK_SECRET`, `DIPLOMADOS_WEBHOOK_PREFIJOS` | Destino Diplomados (prefijos por defecto: `1`) |
| `POLISOFT_WEBHOOK_URL`, `POLISOFT_WEBHOOK_SECRET`, `POLISOFT_WEBHOOK_PREFIJOS` | Destino PoliSoft (prefijos por defecto: `9`) |
| `PAGOS_ENTREGA_INTENTOS`, `PAGOS_ENTREGA_TIMEOUT` | Intentos máximos por entrega (10) y segundos por petición (15) |

Un destino sin URL o sin secreto nunca recibe eventos: su entrega queda `Fallida`.

### Formulario público de pagos

`/pagar` es una página pública (sin sesión) para generar enlaces de pago de conceptos abiertos, igual que `polisoft.test/pagos`:

- Pide nombre, apellido, tipo y número de documento, correo, concepto, valor (mínimo `1000`) y una observación opcional. Los tipos de documento están en `config('pagos.tipos_documento')`.
- Genera el enlace en `PAYMENTEZ_URL` con las credenciales SERVER, con la referencia `10-PT-{documento}-{AAAAMMDDHHMMSS}`, y lo muestra para pagarlo o copiarlo. No se guarda en la base de datos ni se envía por correo.
- Permite 5 enlaces por minuto por IP.
- Paymentez regresa al usuario a `/pagar/exito`, `/pagar/fallo`, `/pagar/pendiente` o `/pagar/revision`.

El prefijo `10` no tiene destino por defecto: sus confirmaciones solo quedan en el panel de notificaciones.

### Contrato del evento (v1)

Cada destino recibe un `POST` con cuerpo JSON y estos headers:

| Header | Valor |
| --- | --- |
| `X-Pagos-Evento` | UUID del evento; es el mismo en todos los reintentos (usarlo para idempotencia) |
| `X-Pagos-Timestamp` | Unix timestamp del envío |
| `X-Pagos-Firma` | `sha256=` + `hash_hmac('sha256', "{timestamp}.{cuerpo}", secreto)` |

```json
{
    "version": 1,
    "evento": "7f1c2a8e-…",
    "institucion": "PS",
    "proveedor": "paymentez",
    "transaccion": {
        "id": "PR-1001",
        "referencia": "1-Inscripcion-25-abc",
        "estado": "aprobado",
        "estado_proveedor": "1",
        "detalle_estado_proveedor": "3",
        "monto": "150000.00",
        "metodo_pago": "tarjeta_credito",
        "codigo_autorizacion": "AUT123"
    },
    "usuario": { "id": "25", "email": "estudiante@correo.com" },
    "datos_proveedor": { "…": "webhook original del proveedor, sin el stoken" }
}
```

- `estado`: `aprobado`, `pendiente`, `cancelado`, `rechazado`, `expirado`, `reembolsado` o `desconocido`. Se reenvían todos.
- `metodo_pago`: `tarjeta_credito`, `pse`, `daviplata` u `otro`.
- `usuario.id` es el `user.id` enviado al proveedor (en PoliSoft el estudiante, en Diplomados la inscripción).

El destino debe:

1. Calcular la firma con el cuerpo **crudo** recibido (`$request->getContent()`), compararla con `hash_equals` y rechazar con `401` si no coincide o si el timestamp tiene más de 5 minutos.
2. Responder `2xx` cuando procesó el evento o cuando ya lo había procesado (mismo `X-Pagos-Evento`); cualquier otra respuesta provoca un reintento.

```php
$cuerpo = $request->getContent();
$timestamp = (string) $request->header('X-Pagos-Timestamp');
$esperada = 'sha256='.hash_hmac('sha256', "{$timestamp}.{$cuerpo}", config('services.router_pagos.secreto'));

abort_unless(hash_equals($esperada, (string) $request->header('X-Pagos-Firma')), 401);
abort_if(abs(time() - (int) $timestamp) > 300, 401);
```



## Tecnologías
- Laravel 13
- PHP 8.5
- Livewire 4
- Composer 2.11
- Node 26.9
- Bootstrap 5.3
- Amazon Web Services



## Links Externos y Créditos

- [Repositorio Base en GitHub (Acceso Privado)](https://github.com/tecnologicosuperior/base)

- [TecnologicoSuperior - Cuenta Institucional GitHub](https://github.com/tecnologicosuperior)

- [Autor: Diego Palacio - Cuenta Institucional GitHub](https://github.com/dapv99)

- [Generador de README](https://readme.so/es)

Creado para las siguientes instituciones:
- Tecnológico Superior
- Politécnico Alto Nivel
- Politécnico Superior de Colombia
