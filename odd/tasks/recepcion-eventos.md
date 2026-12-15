# Recepción de eventos de pagos en PoliSoft y Diplomados

Feature: PoliSoft (`C:/Users/SOFTWARE/Herd/polisoft`) and Diplomados (`C:/Users/SOFTWARE/Herd/diplomados`) receive the signed event v1 that pagos forwards (contract in `C:/Users/SOFTWARE/Herd/pagos/README.md`). Both repos on branch `dev-diego`. Edits only: no commits, no push (the user commits by hand).

## Specs

- S1: "revisa como hacer la implementación en PoliSoft y diplomados para la recepcion de los envios en esos 2 software". Each project exposes a new route that receives the pagos event v1 (`POST /webhooks/pagos`, CSRF-exempt).
- S2: Signature per the pagos contract: `X-Pagos-Firma` = `sha256=` + HMAC-SHA256(`{X-Pagos-Timestamp}.{raw body}`, secret) compared with `hash_equals`; secret from `config('services.router_pagos.secreto')` (env `ROUTER_PAGOS_SECRETO`); timestamp outside ±300 s, missing headers, missing secret or bad signature → `401`.
- S3: Idempotency by `X-Pagos-Evento` (UUID): table `eventos_pagos` with a unique event column; a repeated event responds `200 {"status":"duplicado"}` and never creates a second `Pago`. The event row is stored in the same DB transaction as its effects, so a failure rolls back and pagos retries.
- S4: Processing reuses the current confirmation logic (shared service method used by both the old Paymentez route and the new one): maps the normalized `estado` (`aprobado|pendiente|cancelado|rechazado|expirado|reembolsado|desconocido`) to the project's states (Aprobado, Pendiente, Cancelado, Rechazado, Expirado; `desconocido` → Iniciado; `reembolsado` only stored/logged, no `Pago`), and `metodo_pago` / raw `datos_proveedor.transaction.payment_method_type` to the project's forma de pago. Approved → same effects as today (Pago, crédito in PoliSoft, invoice job, email).
- S5: User decision "Referencia desconocida o monto que no coincide: ¿cómo responder a pagos? — 200 'ignorado' + log (Recomendado)": unknown reference, link already approved, or amount mismatch → `200 {"status":"ignorado"}` plus a log entry; no 403/422 on the new route. `cierre_contable` active → `503` (pagos retries). Processed → `200 {"status":"ok"}`.
- S6 (PoliSoft): User decision "PoliSoft, prefijo 10 (pago libre `10-PT-{documento}-{fecha}`): ¿qué hago al recibir el evento? — Confirmar e ignorar": prefix-10 events respond `200 {"status":"ignorado"}` with a log entry.
- S7: User decision "¿Qué hacemos con los webhooks directos actuales (/confirmar-pago y /pagos/confirmar)? — Mantener en paralelo (Recomendado)": the old routes keep working unchanged in behavior (existing tests stay green).
- S8: Tests for the new route in each project's runner (PoliSoft PHPUnit, Diplomados Pest): valid signature, bad signature, expired timestamp, missing secret, duplicate event, approved, non-approved states, ignored cases (S5/S6), `reembolsado`/`desconocido`, rollback.
- S9: User constraint "Sin commits, esolo edit, nada de push o cosas así, los commits los hago a mano".

## Tasks

- T1 (S1-S5, S7-S9) PoliSoft: new route, signature middleware, `eventos_pagos`, shared service, tests — subagent — sin commit (S9), verificado, revisión review-8e9492732c199c9f aprobada
- T2 (S1-S5, S7-S9) Diplomados: same, plus amount check against the enlace — subagent — sin commit (S9), verificado, revisión review-9b0661a8047cac87 aprobada
- T3 (S6) PoliSoft prefix 10 ignored — part of T1 — sin commit (S9)
- T4 (S1-S9) Independent verification of T1 and T2 — subagent verify — hecho, sin defectos bloqueantes

## Log

- L1: User: "Posteriormente revisa como hacer la implementación en PoliSoft y diplomados para la recepcion de los envios en esos 2 software ¿teiens aceeso para editar esos proyectos?"
- L2: Exploration (read-only): PoliSoft `POST /confirmar-pago` (`PaymentezController`, `PaymentezService::confirmarPago`, Laravel 11, PHP ^8.2, PHPUnit); Diplomados `POST /pagos/confirmar` (`PagoController`, `PaymentezService`, Laravel 13, PHP ^8.5, Pest). Both answer 403 to repeated notices; Diplomados `ConfirmarPagoTest` expects 401/422/200 while the code answers 403 (check before changing). Both working trees clean.
- L3: User answers: "Sin commits, esolo edit, nada de push o cosas así, los commits los hago a mano"; prefix 10 "Confirmar e ignorar"; invalid cases "200 'ignorado' + log (Recomendado)"; old routes "Mantener en paralelo (Recomendado)". Risk: item 2 (signature validation) and item 1 (payment records) → independent verification.
- L4: Implementación sin commits. PoliSoft: 23 tests (19 nuevos + 4 de la ruta vieja) en verde; suite completa con los mismos 3 fallos previos; migración `eventos_pagos` ejecutada en la base local `polisoft_pan` con autorización del usuario. Diplomados: 32 tests nuevos en verde; suite con los mismos 47 fallos previos (13 de ConfirmarPagoTest ya fallaban: esperan 401/422/200 y el código responde 403/500). Verificación independiente de ambos sin defectos bloqueantes.
- L5: Usuario: "Al finalizar lanza una revision con RDD". Revisiones nativas aprobadas con avisos: Diplomados review-9b0661a8047cac87 (sin bloqueo de fila al aprobar: dos aprobaciones simultáneas de la ruta vieja y la nueva pueden crear dos `Pago`; `X-Pagos-Evento` no está ligado al cuerpo firmado; si `notificar()` falla tras el commit no se reintenta; test de +301 s frágil) y PoliSoft review-8e9492732c199c9f (`X-Pagos-Evento` no ligado al cuerpo; `cuerpo` completo en el activity log; los 401 no se registran en el log; los tests dependen de datos existentes en `polisoft_pan`; test de rollback condicionado a la FK). Decisiones de los subagentes pendientes de confirmar: Diplomados ignora una aprobación si la inscripción ya tiene pago manual; PoliSoft también ignora montos distintos; la ruta vieja de PoliSoft ya no envía correo si el email viene vacío.
