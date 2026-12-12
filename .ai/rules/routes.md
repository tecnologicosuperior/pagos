---
paths:
  - 'routes/**'
---

# Routes

## Rutas agrupadas por rol y tareas programadas por clase
En `routes/web.php` agrupa las rutas por rol con `Route::middleware('role:4')->group(...)` (alias definido en `bootstrap/app.php`) y nombra toda ruta con `->name()`. En `routes/console.php` programa con `Schedule::command(Clase::class)->dailyAt(...)` importando la clase, agrupado por comentarios de área.