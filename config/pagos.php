<?php

/**
 * Convierte una lista separada por comas del .env en un arreglo sin espacios ni vacíos.
 *
 * @return array<int, string>
 */
$lista = fn (?string $valor): array => array_values(array_filter(array_map('trim', explode(',', (string) $valor)), 'strlen'));

return [

    /*
    |--------------------------------------------------------------------------
    | Proveedores de pago
    |--------------------------------------------------------------------------
    |
    | Credenciales de cada proveedor que envía webhooks a esta instalación.
    | Cada institución tiene su propia instalación y su propio .env. La URL
    | de Paymentez (linktopay/init_order) genera los enlaces de pago libres.
    |
    */

    'proveedores' => [
        'paymentez' => [
            'url' => env('PAYMENTEZ_URL'),
            'server_code' => env('PAYMENTEZ_SERVER_APP_CODE'),
            'server_key' => env('PAYMENTEZ_SERVER_APP_KEY'),
            'client_code' => env('PAYMENTEZ_CLIENT_APP_CODE'),
            'client_key' => env('PAYMENTEZ_CLIENT_APP_KEY'),
            'ips' => $lista(env('PAYMENTEZ_IPS')),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Destinos
    |--------------------------------------------------------------------------
    |
    | Plataformas que reciben el evento firmado. El destino se elige por el
    | prefijo de la referencia del pago (texto antes del primer guion).
    |
    */

    'destinos' => [
        'diplomados' => [
            'url' => env('DIPLOMADOS_WEBHOOK_URL'),
            'secreto' => env('DIPLOMADOS_WEBHOOK_SECRET'),
            'prefijos' => $lista(env('DIPLOMADOS_WEBHOOK_PREFIJOS', '1')),
        ],
        'polisoft' => [
            'url' => env('POLISOFT_WEBHOOK_URL'),
            'secreto' => env('POLISOFT_WEBHOOK_SECRET'),
            'prefijos' => $lista(env('POLISOFT_WEBHOOK_PREFIJOS', '9')),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Tipos de documento
    |--------------------------------------------------------------------------
    |
    | Opciones del formulario público de pagos. La abreviatura (texto después
    | de " - ", sin puntos) encabeza la descripción del pago en Paymentez.
    |
    */

    'tipos_documento' => [
        'Cédula de Ciudadanía - CC.',
        'Tarjeta de Identidad - TI.',
        'Permiso Especial de Permanencia - PEP.',
        'Permiso de Protección Temporal - PPT.',
        'Cédula ó Identificación de Extranjería - CE.',
        'Número Único de Identificación Personal - NUIP.',
        'Pasaporte - Ppte.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Entregas
    |--------------------------------------------------------------------------
    |
    | Intentos máximos por entrega, segundos de espera entre reintentos (el
    | último valor se repite) y tiempo límite de cada petición.
    |
    */

    'entregas' => [
        'intentos' => (int) env('PAGOS_ENTREGA_INTENTOS', 10),
        'espera' => [60, 300, 900, 1800, 3600, 7200, 21600],
        'timeout' => (int) env('PAGOS_ENTREGA_TIMEOUT', 15),
    ],

];
