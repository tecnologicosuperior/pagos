---
paths:
  - 'app/**'
---

# App

## Todo lo institucional sale de config('institucion.*')
La aplicación es multi-institución: nombre, logo, colores, firmas, URLs y la activación de funcionalidades se leen con `config('institucion.*')`, resuelto por `INSTITUCION_ID`. Nunca escribas en el código el nombre, el logo, los colores ni los datos legales de una institución; añade la clave a `config/institucion.php`.

## Transacciones abiertas a mano
Abre las transacciones a mano: `DB::beginTransaction()`, el trabajo dentro de un `try` cerrado con `DB::commit()`, y `DB::rollBack()` en el `catch`. No uses el closure `DB::transaction()`.

## Facade Auth, helpers config/session/response y Str estático
Accede al usuario con la facade `Auth::`, no con `auth()`. Usa los helpers `config()`, `session()` y `response()` en lugar de sus facades. Para cadenas usa los métodos estáticos de `Str` (`Str::upper`, `Str::title`, `Str::limit`), no la API fluida `Str::of()` ni las funciones nativas de PHP.

## Itera con foreach, no con pipelines de colecciones
Recorre y transforma los resultados de Eloquent con `foreach` nativo. No los conviertas a colecciones para encadenar `map()`/`filter()`.

## Carga las relaciones explícitamente en cada consulta
Carga las relaciones explícitamente en cada consulta con `->with(...)`, o con `$modelo->load(...)` cuando ya tienes la instancia. No declares `protected $with` en los modelos.

## Sintaxis de consultas Eloquent
Inicia las consultas con `Modelo::query()` mientras estas incluyan múltiples pasos o impliquen secciones condicionales, para consultas sencillas y directas, `Modelo::find($id)` es la alternativa más directa. Pasa una relación directa a `with()` como cadena (`->with('role')` o varias sencillas como `->with('role', 'users')`) y reserva el arreglo para relaciones anidadas o restringidas (`->with(['role' => ['permisos.users', 'areas'], 'productos'])`, `->with(['cursos' => fn ($query) => $query->where(...)])`). Escribe los closures como funciones flecha `fn () =>` siempre que el cuerpo sea una sola expresión; usa `function () {}` solo cuando necesites varias sentencias o modificar una variable externa. Filtra con `whereLike()`/`orWhereLike()` en lugar de `where('columna', 'like', ...)`. Cuando el mismo valor se busca en varias columnas, usa `whereAny(['columna1', 'columna2'], 'like', "%{$valor}%")` en lugar de encadenar varios `orWhereLike()`; `whereAny()` ya agrupa sus condiciones entre paréntesis, así que si va solo no lo envuelvas en otro `where(fn ...)`.

## Agrupa los or dentro de when() para no anular los filtros previos
Las condiciones que agrega un closure de `when()` se suman al mismo nivel que los `where` declarados antes; `when()` no las agrupa. Un `orWhere`, `orWhereLike`, `orWhereHas` u otro `or*` suelto dentro de `when()` produce `estudiante_id = ? and (...) or ...`, que devuelve registros que no cumplen los filtros previos y puede exponer información de otros usuarios. Cuando el closure combine condiciones con `or`, envuélvelas siempre en `where(fn ($query) => ...)`:
```php
->where('estudiante_id', $this->estudiante->id)
->when($this->buscar !== '', fn ($query) => $query->where(fn ($query) =>
    $query->whereAny(['proceso', 'descripcion'], 'like', "%{$this->buscar}%")
        ->orWhereHas('creadoPor', fn ($query) => $query->whereLike('nombre', "%{$this->buscar}%"))
))
```
Un `whereAny()` solo, sin otros `or*` a su lado, ya es seguro porque se agrupa a sí mismo.

## Sin capas intermedias sobre Eloquent
Consulta Eloquent directamente desde el componente Livewire o el servicio. No introduzcas repositorios, objetos de consulta, clases Action, DTOs, Form Requests, API Resources, observers ni eventos de dominio.

## Comentarios y PHPDoc propios en español
Escribe los comentarios y los bloques PHPDoc propios en español. Los docblocks generados por los stubs de Artisan se dejan tal cual.