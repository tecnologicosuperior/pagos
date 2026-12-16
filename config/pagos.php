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
    | Cada institución tiene su propia instalación y su propio .env.
    |
    */

    'proveedores' => [
        'paymentez' => [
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
            'prefijos' => $lista(env('POLISOFT_WEBHOOK_PREFIJOS', '9,10')),
        ],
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
