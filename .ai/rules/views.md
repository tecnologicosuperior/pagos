---
paths:
  - 'resources/views/**'
---

# Views

## La lógica de la interfaz vive en componentes Livewire MFC
La lógica de la interfaz vive en componentes Livewire MFC ubicados en `resources/views/<área|módulo>/⚡<componente>/`. Crea el componente ahí, no en `app/Livewire`.

## Formato de componente Livewire: clase anónima y $this->view()
Declara el componente como clase anónima (`new class extends Component`) en `<componente>.php`, junto a su `<componente>.blade.php` y, si hace falta, su `<componente>.js`. Define `render()` solo cuando pases datos, y devuelve siempre `$this->view([...])`, nunca `view('...')`.

## Invoca los componentes con el namespace del área|módulo
Invoca los componentes Livewire con `<livewire:area|módulo::ruta.componente>`, usando el namespace del área|módulo declarado en `config/livewire.php`.

## Valida con atributos #[Validate] en las propiedades
Valida con `#[Validate('required|numeric|exists:tabla,id')]` sobre las propiedades públicas y llama `$this->validate()` sin argumentos dentro del método de acción. No uses Form Requests ni un método `rules()`.

## Autoriza dentro del try y captura AuthorizationException
Autoriza con `$this->authorize('ability', $modelo)` como primera línea del `try` del método de acción, y captura `catch (AuthorizationException)` para emitir `$this->dispatch('errorAuth')`.

## Errores de regla de negocio como ValidationException
Para una regla de negocio que el usuario debe corregir, lanza `ValidationException::withMessages(['campo' => ['Mensaje en español.']])` en lugar de una excepción genérica.

## Comunicación entre componentes con dispatch y #[On]
Comunica componentes con `$this->dispatch('evento')` y refresca otro componente con `$this->dispatch('$refresh')->to('area::componente')`. Escucha los eventos con `#[On('evento')]`.

## Bindings de Livewire: live con debounce y submit.prevent
Enlaza los campos con `wire:model.live.debounce.400ms`, envía los formularios con `wire:submit.prevent="metodo"` y pon `wire:ignore.self` en el `<div>` raíz de los modales.

## Campos de formulario con los componentes x-form
Construye los campos con `<x-form.input>`, `<x-form.select>`, `<x-form.textarea>`, etc., pasando `label`, `field` e `icon`. `field` va en kebab-case y la propiedad Livewire en camelCase (`field="fecha-inicio"` ↔ `$fechaInicio`).

## Maqueta con Bootstrap 5.3, Iconify, Vite y assets de public
Maqueta con clases de Bootstrap 5.3. Usa `<iconify-icon icon="mdi:*"></iconify-icon>` para los iconos: el valor sigue el formato `colección:nombre`, no clases `mdi mdi-*`. La dependencia `iconify-icon` se importa desde `resources/js/app.js`; importa las dependencias de estilos desde `resources/css/app.css` y carga ambos recursos con `@vite`. Las dependencias de frontend se gestionan con npm y Vite, no se copian a `public/assets/vendor/**`. Usa `public/assets/**` con `asset()` para recursos estáticos propios. `resources/css/app.css` contiene los estilos de la aplicación. No hay Tailwind.

## Texto de interfaz en español, sin __()
Escribe el texto de la interfaz directamente en español en el Blade. No envuelvas cadenas en `__()`; `lang/es/validation.php` cubre solo los mensajes de validación.

## Un único rol: Administrador
El software tiene un único rol, Administrador (id 1), y las rutas se protegen con el middleware `role:1`. No hay directivas Blade por rol: para mostrar u ocultar secciones según la sesión usa `@auth` y `@guest`.

## Exporta a Excel con OpenSpout desde el componente
Genera archivos XLSX desde el componente con `openspout/openspout`, disponible en Composer. Usa `OpenSpout\Writer\XLSX\Writer` y `OpenSpout\Common\Entity\Row`: abre el archivo con `openToFile($ruta)`, agrega cada fila con `addRow(Row::fromValues([...]))` y cierra el escritor con `close()`.

## Todo lo institucional sale de config('institucion.*')
La aplicación es multi-institución: nombre, logo, colores, firmas, URLs y la activación de funcionalidades se leen con `config('institucion.*')`, resuelto por `INSTITUCION_ID`. Nunca escribas en el Blade el nombre, el logo, los colores ni los datos legales de una institución; añade la clave a `config/institucion.php`.

## Transacciones abiertas a mano
Abre las transacciones a mano: `DB::beginTransaction()`, el trabajo dentro de un `try` cerrado con `DB::commit()`, y `DB::rollBack()` en el `catch`. No uses el closure `DB::transaction()`.

## Facade Auth, helpers config/session/response y Str estático
Accede al usuario con la facade `Auth::`, no con `auth()`. Usa los helpers `config()`, `session()` y `response()` en lugar de sus facades. Para cadenas usa los métodos estáticos de `Str` (`Str::upper`, `Str::title`, `Str::limit`), no la API fluida `Str::of()` ni las funciones nativas de PHP.

## Itera con foreach, no con pipelines de colecciones
Recorre y transforma los resultados de Eloquent con `foreach` nativo. No los conviertas a colecciones para encadenar `map()`/`filter()`.

## Carga las relaciones explícitamente en cada consulta
Carga las relaciones explícitamente en cada consulta con `->with(...)`, o con `$modelo->load(...)` en el `mount()` del componente. No declares `protected $with` en los modelos.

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

## Comentarios y PHPDoc propios en español
Escribe los comentarios y los bloques PHPDoc propios en español. Los docblocks generados por los stubs de Artisan se dejan tal cual.