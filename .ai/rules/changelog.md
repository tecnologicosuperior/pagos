---
paths:
  - 'CHANGELOG*.md'
---

# Changelog

## Estructura y orden
- Mantén el archivo como un registro cronológico descendente: `Unreleased` primero y, debajo, las versiones publicadas de la más reciente a la más antigua.
- Conserva al inicio el ancla `<a name="changelog-top"></a>` y el título `# Changelog`.
- Usa `## Unreleased` para cambios que todavía están en desarrollo. Sus entradas se categorizarán posteriormente cuando pasen a versiones publicadas. Separa esta sección de la última versión con una línea `<hr>`.
- No dejes una línea en blanco entre el encabezado de una categoría (`### ...`) y su primera entrada.
- Separa los bloques de versiones publicadas con el cierre indicado en «Cierre de versión».

## Versiones y fechas
- Encabeza cada versión publicada con `## [versión](enlace-de-comparación) | <small>AAAA-MM-DD</small>`, usando la fecha ISO 8601 en que se cierra esa versión.
- Enlaza cada versión con la comparación de GitHub frente a su versión anterior. La primera versión histórica no lleva enlace de comparación.
- Aplica el versionamiento del equipo: PATCH para cierres periódicos de cambios; MINOR para cerrar módulos funcionales o etapas importantes, incluidos cambios incompatibles; conserva MAJOR en `0` mientras el software sea inestable y de uso interno, y usa `1` al declarar su estabilidad y disponibilidad pública. Considera un aumento de MAJOR para una actualización masiva posterior a la conclusión del desarrollo y mantenimiento activo.
- Se permiten sufijos pre-release como `-alpha` o `-beta` cuando sean pertinentes. No inventes versiones, fechas, etiquetas Git ni enlaces: obténlos del contexto disponible.

## Categorías y clasificación
Clasifica cada cambio por su propósito y efecto esencial, no solo por los archivos o tecnologías modificados. Usa estos títulos exactos y sus emojis en el siguiente órden:

- `### ✨ New Features`: capacidad que antes no existía.
- `### 🛠️ Tweaks & Improvements`: mejora o alteración de una funcionalidad existente; úsala como alternativa cuando ninguna otra categoría encaje mejor.
- `### 🐛 Bug Fixes`: corrección de un comportamiento defectuoso.
- `### 💄 Styling`: cambio principalmente visual o cosmético.
- `### 🛡️ Security`: mejora, modificación o corrección relacionada con la seguridad.
- `### ♻ Code Refactoring`: cambio estructural interno sin alterar intencionalmente el comportamiento.
- `### 📑 Documentation`: cambio en la documentación. Incluye bloques PHPDoc y cambios sustanciales en documentación de componentes a través de comentarios.

Si un cambio parece pertenecer a más de una categoría, usa esta prioridad como ayuda, sin sustituir el análisis de su propósito: Security > Bug Fixes > New Features > Styling > Documentation > Code Refactoring > Tweaks & Improvements.

Cuando un cambio contenga un componente visual y otro funcional que sean realmente independientes, puedes registrarlos por separado en sus categorías respectivas. No dupliques una misma modificación de manera innecesaria ni registres detalles triviales, pero incluye todo cambio importante para que el Changelog sea una fuente de verdad completa y legible. Evita encabezados de categoría vacíos.

## Redacción de entradas
- Antes de editar, inspecciona el estado local actual del changelog y sus cambios sin commit. Al preparar un release, usa el contenido local como fuente de verdad; no reconstruyas ni reemplaces sus entradas basándote únicamente en `HEAD` o en el historial de Git.
- Cuando se te indique, convierte el contenido de la sección Unreleased en un nuevo release como se te indique. Conserva todos los cambios registrados por el usuario. Puedes agrupar entradas relacionadas, pero cada cambio distinto debe seguir siendo identificable en el texto final; consolida solo duplicados reales y verifica la cobertura de cada entrada de origen, sin tomar la cantidad de viñetas como medida de que no hubo omisiones.
- Si la sección Unreleased se encuentra vacía y se solicita generar una nueva versión, analiza los cambios y mensajes de commit existentes desde la última versión a través de Git para construir el listado. No inventes cambios inexistentes.
- Escribe descripciones breves, claras, impersonales y normalmente en español respetando la terminología de programación en inglés.
- Prefiere una frase nominal: sustantivo de acción + elemento modificado; por ejemplo, «Configuración de las rutas para el módulo de usuarios».
- Cuando nombres elementos visibles para el usuario (opciones, documentos, entregables, estados, columnas o campos), verifica en el código su nombre exacto; no lo infieras a partir del mensaje del commit ni de nombres parecidos.
- Cuando aporte a la entrada, identifica el componente afectado en negrita al inicio esta (`- **Productos**: ...`) o agrupa entradas consecutivas del mismo componente bajo un H4 (`#### Productos`). Elige la opción que evite redundancias y procura reutilizar los títulos presentes en versiones anteriores que coincidan con los cambios alterados.
- Evalúa la agrupación por componente dentro de cada categoría: a partir de 3 entradas del mismo componente, agrúpalas bajo un H4 siempre que sea factible en lugar de repetir el prefijo en negrita; con 1 o 2 entradas, prefiere el prefijo en negrita, salvo que la categoría esté organizada por completo en grupos H4 y mantener ese formato aporte consistencia. Ambos formatos pueden convivir en una misma categoría.
- Cuando una categoría combine ambos formatos, ubica primero las entradas con prefijo en negrita o sin componente y después los grupos H4, ya que toda entrada posterior a un H4 se interpreta como parte de ese grupo. Separa cada grupo H4 del anterior con una línea en blanco, sin dejarla entre el H4 y su primera entrada.
- Añade al comienzo de la entrada solo las etiquetas que correspondan: `**[🚀 perf]**` para rendimiento, `**[📦 deps]**` para dependencias, `**[⚠️ breaking]**` para incompatibilidades y `**[🗑️ deprecated]**` para funcionalidad obsoleta o eliminada. Puedes combinar varias, separadas por espacios.

## Cierre de versión
Al final de cada versión publicada, conserva este enlace de retorno:

```markdown
<div align="right">

[![](https://img.shields.io/badge/-BACK_TO_TOP-151515?style=flat-square)](#changelog-top)

</div>
```

Después, añade `**Full Changelog**:` seguido de la URL directa de commits con el formato `https://github.com/<owner>/<repo>/commits/v<versión>` (por ejemplo, `https://github.com/tecnologicosuperior/pagos/commits/v0.1.0`); no uses un enlace de comparación ni lo envuelvas en sintaxis Markdown. Añade después una línea `<hr>` para separar versiones.