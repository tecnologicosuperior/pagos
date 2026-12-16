<?php

use Hashids\Hashids;
use Illuminate\Support\Str;

test('los hashids usan la sal y la longitud de la configuración, no de env()', function () {
    config(['app.hashids.salt' => 'sal-de-prueba', 'app.hashids.length' => 8]);

    $hash = Str::encodeHashID(15);

    expect($hash)->toBe((new Hashids('sal-de-prueba', 8))->encode(15))
        ->and(Str::length($hash))->toBeGreaterThanOrEqual(8)
        ->and(Str::decodeHashID($hash))->toBe(15);
});

test('sin HASHIDS_SALT ni HASHIDS_LENGTH la configuración usa sal vacía y longitud 0, y la longitud se convierte a entero', function () {
    $originales = ['HASHIDS_SALT' => getenv('HASHIDS_SALT'), 'HASHIDS_LENGTH' => getenv('HASHIDS_LENGTH')];

    $definir = function (string $clave, ?string $valor): void {
        if ($valor === null) {
            putenv($clave);
            unset($_ENV[$clave], $_SERVER[$clave]);

            return;
        }

        putenv("{$clave}={$valor}");
        $_ENV[$clave] = $_SERVER[$clave] = $valor;
    };

    try {
        $definir('HASHIDS_SALT', null);
        $definir('HASHIDS_LENGTH', null);

        expect((require config_path('app.php'))['hashids'])->toBe(['salt' => '', 'length' => 0]);

        $definir('HASHIDS_LENGTH', '8');

        expect((require config_path('app.php'))['hashids']['length'])->toBe(8);
    } finally {
        foreach ($originales as $clave => $valor) {
            $definir($clave, $valor === false ? null : $valor);
        }
    }
});

test('con la sal vacía y longitud 0 un id se codifica y se decodifica', function () {
    config(['app.hashids.salt' => '', 'app.hashids.length' => 0]);

    expect(Str::decodeHashID(Str::encodeHashID(42)))->toBe(42);
});

test('un hashid inválido se decodifica como null', function () {
    config(['app.hashids.salt' => 'sal-de-prueba', 'app.hashids.length' => 8]);

    expect(Str::decodeHashID('no-es-un-hash'))->toBeNull();
});
