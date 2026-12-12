---
paths:
  - 'app/Models/**'
---

# Models

## Forma del modelo: $table explícito, $guarded y LogsActivity
Declara siempre `protected $table` con el nombre real de la tabla en español y `protected $guarded = []`. Usa `use HasFactory, LogsActivity;` con el `getActivitylogOptions()` estándar (`LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs()`). Nombra las relaciones en español camelCase y pasa la clave foránea como segundo argumento cuando no sea la convencional.

## Listas de opciones como constantes del modelo
Las listas de opciones se declaran como constantes del modelo en MAYÚSCULAS con guion bajo y en plural (`Encuesta::TIPOS`, `User::TIPOS_DOCUMENTO`) con las etiquetas completas en español, y la columna se guarda como `enum()` en la base de datos. No crees enums de PHP ni `casts()` para ellas.

## Valores derivados como métodos formatearX(), sin accessors
Los valores derivados se exponen como métodos públicos normales, por convención `formatearX()` con una expresión `match`. No uses la clase `Attribute` ni accessors `getXxxAttribute()`.