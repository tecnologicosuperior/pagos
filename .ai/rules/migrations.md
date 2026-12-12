---
paths:
  - 'database/migrations/**'
---

# Migrations

## Listas de opciones como constantes del modelo
Las listas de opciones se guardan como columnas `enum()` con las etiquetas completas en español, y el conjunto de valores se declara además como constante en MAYÚSCULAS con guion bajo y en plural en el modelo. No se usan enums de PHP ni casts.

## Claves foráneas: foreignIdFor por defecto
Declara la clave foránea con `$table->foreignIdFor(Modelo::class)->constrained()` cuando la columna sigue la convención `<modelo>_id`. Si la columna tiene nombre propio en español (`creado_por`, `lugar_residencia`), usa `$table->foreignId('nombre')->constrained('tabla')`. Reserva `$table->foreign(...)` para nombrar el constraint o añadirlo en un `Schema::table` posterior.

## down() siempre revierte de verdad
Escribe siempre un `down()` que revierta de verdad el `up()`, incluida la definición anterior de una columna `enum()` modificada con `->change()`. No dejes el método vacío.

## Esquema y nombres de migración en español
Nombra tablas y columnas en español snake_case, y el archivo de migración también en español (`add_fecha_icfes_to_informacion_siet`).