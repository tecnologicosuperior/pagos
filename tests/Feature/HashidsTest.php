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

test('un hashid inválido se decodifica como null', function () {
    config(['app.hashids.salt' => 'sal-de-prueba', 'app.hashids.length' => 8]);

    expect(Str::decodeHashID('no-es-un-hash'))->toBeNull();
});
