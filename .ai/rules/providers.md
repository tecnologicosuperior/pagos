---
paths:
  - 'app/Providers/**'
---

# Providers

## Helpers globales como macros de Str
Los helpers globales de formateo se registran como `Str::macro('nombre', fn (...) => ...)` en `AppServiceProvider::boot()` y se llaman como `Str::nombre()` (`Str::currency`, `Str::numeroALetras`, `Str::encodeHashid`, `Str::celular`). No crees un `helpers.php` ni funciones globales.