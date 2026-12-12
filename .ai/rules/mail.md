---
paths:
  - 'app/Mail/**'
---

# Mail

## Mailables agrupados por área/módulo con remitente de config
Coloca el mailable en `app/Mail/<Área|Módulo>/` con su vista en `resources/views/emails/<área|módulo>/`. Recibe el modelo por propiedad promovida en el constructor y hazle `->load()` ahí. El remitente se define con `from: new Address(config('mail.<area>'), '<Área>')` en caso de que aplique, de lo contrario se usa en esa misma estructura `from: new Address(config('mail.from.address'), config('mail.from.name'))` según esté configurado. El asunto va en español.