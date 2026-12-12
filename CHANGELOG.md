<a name="changelog-top"></a>

# Changelog

## Unreleased

- **Webhooks**: Recepción de webhooks de Paymentez con validación del `stoken` (credenciales SERVER y CLIENT) y registro de cada notificación.
- **Entregas**: Reenvío de todos los estados a PoliSoft y Diplomados según el prefijo de la referencia, con evento propio firmado con HMAC-SHA256 y reintentos con espera creciente.
- **Notificaciones**: Control de notificaciones duplicadas por transacción, estado y detalle.
- **Webhooks**: Filtro opcional de IPs y rangos CIDR por proveedor (`PAYMENTEZ_IPS`).
- **Documentación**: Contrato del evento v1 y variables de entorno en el README.

<hr>
