---
paths:
  - 'app/Console/Commands/**'
---

# Commands

## Comandos app: con chunkById y Log::error por elemento
Los comandos usan `$signature = 'app:nombre-en-kebab'` y descripción en español. Recorre grandes volúmenes con `chunkById` y envuelve cada elemento en `try`/`catch (Throwable $e)` registrando `Log::error('Mensaje en español', ['campo' => $valor, 'exception' => $e])`, para que un fallo no aborte el lote.