# Enlaces de pago de conceptos abiertos en pagos

Feature: port PoliSoft's public free-payment form (`polisoft.test/pagos`, single-file component `resources/views/contabilidad/⚡generar-enlace-pago/generar-enlace-pago.php`, `PaymentezService::generarLinkPagoLibre`, test `tests/Feature/GenerarEnlacePagoLibreTest.php`) into pagos. Branch `dev-diego`; work-unit commits in Spanish (`.ai/rules/commits.md`).

## Specs

- S1: User (L1): "Implementa ahora el formulario que hay en la vista de polisoft.test/pagos dentro de este proyecto para generar los enlaces de pago de conceptos abiertos." Same fields, rules, labels, placeholders and texts as PoliSoft, rendered with pagos components and layout:
  - nombre `required|string|min:2|max:60` ("Nombre *" / "Nombres"); apellido same ("Apellido *" / "Apellidos"); tipoDocumento required, in the document-type list ("Tipo de Documento *"); documento `required|alpha_num|min:5|max:20` ("Documento *" / "1234567890"); correo `required|email|max:120` ("Correo *" / "mail@example.com"); concepto `required|string|min:3|max:100` ("Concepto *" / "¿Qué vas a pagar?"); valor `required|integer|min:1000` ("Valor *"); observacion `nullable|string|max:120` ("Observación" / "Información adicional sobre el pago (opcional)"). Live validation per field.
  - Heading "Realizar un Pago"; intro "Diligencia tus datos y el concepto del pago para generar un enlace de pago seguro con Paymentez."; button "Generar Enlace de Pago"; error "No fue posible generar el enlace de pago. Intenta de nuevo en unos minutos."
  - Success: "¡Tu enlace de pago está listo!" and "Ábrelo para completar el pago de $X por concepto de …, o cópialo para compartirlo.", read-only link with Copiar/Copiado button, "Pagar" link (new tab) and "Generar Otro Enlace" that resets the form. No redirect, no email.
  - Document types: the same 7 entries as PoliSoft `User::TIPOS_DOCUMENTO`, kept in pagos config.
- S2: User decision "Público, como en PoliSoft (Recomendado)": the form is public (no auth); rate limit 5 links per minute per IP, message "Has generado demasiados enlaces de pago. Intenta de nuevo en N segundos."
- S3: Link generation like PoliSoft: POST to a new config URL (env `PAYMENTEZ_URL`, Paymentez `linktopay/init_order`) with header `auth-token` = base64(`server_code;timestamp;sha256(server_key.timestamp)`) using the existing SERVER credentials in `config/pagos.php`; 30 s timeout; body `user {id: documento, email, name, last_name}` (names trimmed and upper-cased), `order {dev_reference: '10-PT-'.documento.'-'.YmdHis, description: "{ABBR} {doc} - {concepto}[ / {observacion}]" cut to 250, amount int, installments_type 0, currency COP}`, `configuration {partial_payment false, allowed_payment_methods ['All','Cash','BankTransfer','Card'], success/failure/pending/review urls}`; returns `data.payment.payment_url`; failure is logged.
- S4: User decision "Páginas nuevas en pagos (Recomendado)": public return pages in pagos for success, failure, pending and review, styled with pagos, used as the S3 configuration URLs.
- S5: User decision "Solo quedan en el panel de pagos (Recomendado)": prefix 10 is removed from the PoliSoft destination default (`POLISOFT_WEBHOOK_PREFIJOS` default `9`), so these confirmations stay only in the pagos notifications panel. README and CHANGELOG updated.
- S6: User decision "No, como en PoliSoft (Recomendado)": generated links are not stored; no new table or migration.
- S7: Tests (Pest) mirroring PoliSoft's: public page loads without auth; link generated with exact HTTP body (header, upper-case names, int amount, exact description, dev_reference prefix `10-PT-{doc}-`) and no DB writes; Paymentez error shows the error text; required fields and 1000 minimum enforced with nothing sent; rate limit on the 6th attempt; return pages load publicly; prefix 10 is no longer routed to PoliSoft by default.

## Tasks

- T1 (S1-S7) Implement config, service, public Livewire page, return pages, prefix change, tests, README/CHANGELOG — worker — done (sin commit aún), 111 tests en verde
- T2 (S1-S7) Verify and native review — done: verificación S1-S7 pass; namespace `pagos::` y test sin PAYMENTEZ_URL agregados; commits b4b0f3e (prefijo 10) y 9516357 (formulario); revisión review-15375000382d867f aprobada
- T3 (S1, S3) Fix review advisories R1-001 (`#[Locked]` enlacePago) and R3/R4-001 (log 2xx response without payment_url) — inline, test-first — done

## Log

- L1: User: "Implementa ahora el formulario que hay en la vista de polisoft.test/pagos dentro de este proyecto para generar los enlaces de pago de conceptos abiertos."
- L2: Exploration: PoliSoft form is public, free-text concept, saves nothing; pagos has SERVER/CLIENT credentials in `config/pagos.php` but no init_order URL, no return pages, no document-type list. `.env.example` is blocked by the safety policy (the user adds `PAYMENTEZ_URL` by hand). The PoliSoft "instructivo" page and its footer link are out of scope (not requested; depends on `institucion.medios-pago`).
- L3: User answers: "Público, como en PoliSoft (Recomendado)"; "Páginas nuevas en pagos (Recomendado)"; "Solo quedan en el panel de pagos (Recomendado)"; "No, como en PoliSoft (Recomendado)".
- L4: T1 worker: routes `GET /pagar` (`pagos.formulario`), `/pagar/exito`, `/pagar/fallo`, `/pagar/pendiente`, `/pagar/revision`; component `resources/views/pagos/⚡generar-enlace-pago/`; `config('pagos.tipos_documento')`; `PaymentezService::tokenAutenticacion()` and `generarEnlacePagoLibre()`; env `PAYMENTEZ_URL`. RED 11 errors + 1 failure, GREEN 23/23; suite 111. Deviations: `rules()` only for tipoDocumento (config-driven list); component found by `component_locations` without a `pagos::` namespace in config/livewire.php; amount shown with `Str::currency` (`$150,000`).
