<?php

$colores = [
    'primary' => env(env('INSTITUCION_ID') . '_COLOR_PRIMARY'),
    'secondary' => env(env('INSTITUCION_ID') . '_COLOR_SECONDARY'),
    'tertiary' => env(env('INSTITUCION_ID') . '_COLOR_TERTIARY'),
    'black' => env(env('INSTITUCION_ID') . '_COLOR_BLACK', '0, 0, 0'),
    'hover-primary' => env(env('INSTITUCION_ID') . '_HOVER_PRIMARY'),
    'hover-secondary' => env(env('INSTITUCION_ID') . '_HOVER_SECONDARY'),
    'hover-tertiary' => env(env('INSTITUCION_ID') . '_HOVER_TERTIARY'),
];

return [

    /*
    |--------------------------------------------------------------------------
    | Datos de la institución
    |--------------------------------------------------------------------------
    |
    | Nombre y datos relevantes de la institución.
    |
    */

    'nombre' => env('INSTITUCION_NOMBRE', '-'),
    'id' => env('INSTITUCION_ID', '-'),
    'legal' => env('INSTITUCION_NOMBRE_LEGAL', '-'),
    'url' => env('INSTITUCION_URL', '/'),
    'url-politica' => env('INSTITUCION_URL_POLITICA', '/'),
    'rut' => env('INSTITUCION_URL_RUT'),
    'nit' => env('INSTITUCION_NIT', '-'),
    'direccion' => env('INSTITUCION_DIRECCION', '-'),
    'telefono' => env('INSTITUCION_TELEFONO', '-'),
    'leyenda' => env('INSTITUCION_LEYENDA', '-'),
    'licencia' => env('INSTITUCION_LICENCIA', '-'),

    /*
    |--------------------------------------------------------------------------
    | Recursos Institucionales
    |--------------------------------------------------------------------------
    |
    | Recursos visuales y de comunicación de la institución.
    |
    */

    'favicon' => env('INSTITUCION_FAVICON', 'assets/images/favicon.ico'),
    'logo' => env('INSTITUCION_LOGO', 'assets/images/logo.png'),
    'logo-inv' => env('INSTITUCION_LOGO_INV', 'assets/images/logo-inv.png'),
    'fondo' => env('INSTITUCION_FONDO'),
    'login' => env('INSTITUCION_LOGIN'),

    /*
    |--------------------------------------------------------------------------
    | Colores institucionales
    |--------------------------------------------------------------------------
    |
    | Colores definidos en el manual de marca/estilo de la institución en la que
    | se espera implementar el software. Se cuenta con tres colores en orden de
    | predominancia, un color negro en caso de la institución usar un tono en particular,
    | o negro puro en su defecto. Además, cada color de los tres principales,
    | cuenta con una versión alternativa, para usarse en hovers y situaciones similares.
    |
    */

    'color' => $colores,

];