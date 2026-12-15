# Setup de un nuevo proyecto

Instrucciones para guiar al desarrollador en la configuración inicial de un proyecto creado a partir de la plantilla `tecnologicosuperior/base` (secciones 0 a 10) y en la posterior reintegración de instituciones excluidas (sección 11). Síguelas únicamente cuando se soliciten, en el orden indicado, y confirma con el desarrollador antes de cada paso que no sea reversible.

## Instituciones
| ID | Nombre | Dominio | Prefijo de base de datos |
| --- | --- | --- | --- |
| `TS` | Tecnológico Superior | `tecnologicosuperior.edu.co` | `tecnologicosuper` |
| `PAN` | Politécnico Alto Nivel | `politecnicoaltonivel.edu.co` | `polialtonivel` |
| `PS` | Politécnico Superior de Colombia | `politecnicosuperior.edu.co` | `polisupe` |

- **Prioridad**: TS > PAN > PS. La **institución por defecto** es la primera incluida según este orden; en adelante, toda referencia a «la institución por defecto» o `<DEFAULT>` se refiere a ella.
- Cuando se enumeren instituciones (comentarios de los entornos, README), hazlo en orden de prioridad.

## 0. Verificación previa
- Antes de modificar cualquier archivo, ejecuta `git remote get-url origin`. Si apunta a `tecnologicosuperior/base`, te encuentras en la plantilla: detente y advierte al desarrollador.
- Revisa la rama principal del remoto con `git ls-remote --symref origin HEAD`. Si no es `refs/heads/master` (por ejemplo, `main`), **pausa el setup**: advierte al desarrollador que debe renombrarla él mismo en GitHub y pídele que indique cuándo continuar. No modifiques nada en el remoto. Al reanudar, ejecuta `git fetch origin --prune`, vuelve a revisar y continúa solo si es `master`.
- Con el remoto confirmado, ejecuta `git branch -M master` y, si la rama local seguía a otra, `git branch -u origin/master`.
- No crees commits ni hagas push salvo que se te indique (ver sección 10).

## 1. Recolección de datos
Pregunta los siguientes datos y, antes de editar, presenta un resumen con los valores derivados para su confirmación:

- **Instituciones** (pregúntalo primero): presenta una lista de selección con `TS`, `PAN` y `PS`, todas marcadas por defecto. Debe quedar **al menos una** marcada; si el desarrollador las desmarca todas, rechaza la selección y vuelve a preguntar. Incluye en el resumen las instituciones incluidas, las excluidas y la institución por defecto resultante.
- **Versión fuente de la plantilla**: no se pregunta; tómala del primer encabezado `## [x.y.z]` del `CHANGELOG.md` heredado **antes** de reiniciarlo. Se usa en el mensaje de commit.
- **Nombre del proyecto** (`APP_NAME`), por ejemplo «Gestión Académica».
- **Nombre del repositorio**: por defecto, el nombre del remoto `origin` o, si no existe, el de la carpeta del proyecto. Se usa en la URL local, el bucket, los buzones de correo, la base de datos y Composer.
- **Valores derivados** a confirmar: slug (`gestion-academica`), PascalCase (`GestionAcademica`) y sufijo de base de datos (`gestion_academica`).
- **README**: descripción breve, área(s) a las que pertenece (pregúntalas siempre) y si el proyecto tendrá **más de un autor**. La fecha de creación no se pregunta: es siempre la fecha actual.
- **Usuario inicial del seeder**: pregunta `nombre`, `email` y `documento` (usado también como `password` inicial). `sexo` no se pregunta: es siempre `Masculino`.
  - Si el `email` se ingresa sin dominio (sin `@`, por ejemplo `sebastianospina`), complétalo con el dominio de la institución por defecto según la tabla de instituciones (por ejemplo, `sebastianospina@tecnologicosuperior.edu.co` si TS está incluida).
  - Si la selección de instituciones cambia antes de la confirmación y con ello la institución por defecto, recalcula el dominio de un email completado de esta forma. Un email ingresado con dominio propio se conserva tal cual.
  - Muestra el email final en el resumen.

## 2. Archivos de entorno
**Dependencias del proyecto (obligatorio, antes de editar los entornos)**: ni `vendor/` ni `node_modules/` forman parte del repositorio, y el setup los necesita antes de su final:

- Sin `vendor/`, Artisan no funciona, por lo que `key:generate` (en esta sección), `env:encrypt` (sección 4) y `composer update --lock` (sección 5) fallarían.
- Sin `node_modules/`, `npm ls` falla y `npm outdated` no puede comparar las versiones instaladas al revisar las tecnologías del README (sección 7).

Ejecuta siempre ambas instalaciones en este punto, en este orden y sin pedir confirmación; solo informa al desarrollador:

1. `composer install --no-interaction --no-progress 2>&1 | Select-Object -Last 25`. Se considera correcta si `$LASTEXITCODE` es `0` y existe `vendor/autoload.php`; confirma además que Artisan responde con `php artisan --version`.
2. `npm install --no-audit --no-fund 2>&1 | Select-Object -Last 25`. Se considera correcta si `$LASTEXITCODE` es `0` y existe `node_modules/.package-lock.json`.

En Bash, sustituye el recorte por `| tail -n 25`. Ejecuta ambos comandos con un tiempo de espera amplio, ya que cada uno puede tardar varios minutos; los flags y el recorte evitan miles de líneas de salida.

- **No** uses el script `composer run setup` heredado del skeleton de Laravel.
- En Windows, la extracción de miles de archivos en `vendor/` o `node_modules/` puede chocar a mitad de la instalación con bloqueos transitorios del antivirus o de indexadores (Windows Defender, el indexador de búsqueda o extensiones del IDE), con errores como `Access is denied`, `Permission denied`, `failed to open stream`, `Could not delete`, `EPERM` o `EBUSY`. Para prevenirlos desde el inicio:
  - Antes de instalar, verifica que ningún proceso esté usando el proyecto (`npm run dev`, `composer run dev`, workers de colas o `php artisan serve`).
  - Evalúa el resultado por `$LASTEXITCODE` y por los archivos indicados, no por el aspecto de la salida: Composer y npm escriben su progreso y sus avisos en stderr, y PowerShell puede presentarlos como error aunque la instalación termine bien.
  - Si aparece un error de bloqueo de archivos, no elimines `vendor/` ni `node_modules/` ni cambies de estrategia: el error es transitorio y ambas instalaciones son reanudables. Espera unos segundos y vuelve a ejecutar el mismo comando, que reutiliza lo ya extraído, hasta 3 intentos en total por instalación.
  - Si persiste tras el tercer intento, detente y sugiere al desarrollador excluir temporalmente la carpeta del proyecto del análisis en tiempo real del antivirus, o cerrar el IDE, antes de reintentar.
- Si `npm install` modifica `package-lock.json`, no lo reviertas: el cambio de `name` de la sección 5 se aplica después sobre ese archivo.

**Transformación de los entornos**: `.env` es la copia activa de la institución por defecto. Aplica exactamente la misma transformación en `.env` y en los `.env-<inst>` de las instituciones incluidas; entre ellos solo pueden diferir los valores propios de cada institución. Los entornos de las instituciones excluidas se eliminan en la sección 3, por lo que no es necesario transformarlos.

| Variable | Plantilla | Nuevo proyecto |
| --- | --- | --- |
| `APP_NAME` | `"Base Laravel"` | `"<Nombre>"` |
| `APP_VERSION` | versión de la plantilla | `0.1.0` |
| `APP_URL` | `http://base.test` | `http://<repo>.test` |
| `APP_KEY` | compartida por todos | `php artisan key:generate --show` **una sola vez** y el mismo valor en todos los entornos |
| `HASHIDS_SALT` | `Base<INST>` | `<PascalName><INST>` |
| `AWS_BUCKET` | `base-bucket-<inst>` | `<repo>-bucket-<inst>` |
| `AWS_SENDER_EMAIL`, `MAIL_TO_ADDRESS`, `MAIL_BCC_ADDRESS` | `mail@<dominio>` | `<repo>@<dominio>`, conservando el dominio de cada institución |
| `DB_DATABASE` | `<prefijo>_base` | `<prefijo>_<repo_con_guiones_bajos>`, conservando el prefijo de cada institución |

Al terminar, compara entre sí los `.env-<inst>` incluidos: las diferencias deben ser las mismas líneas institucionales que antes del cambio, y `.env` debe coincidir con el de la institución por defecto. Si `.env` contenía otra institución, reemplázalo por una copia del `.env-<DEFAULT>`.

## 3. Exclusión de instituciones
Omite esta sección si las tres instituciones están incluidas. Por cada institución **excluida**:

1. Elimina su archivo `.env-<inst>` (`.env-ts`, `.env-pan` o `.env-ps`).
2. En los entornos restantes, elimina su bloque completo de colores (`<INST>_COLOR_PRIMARY`, `_SECONDARY`, `_TERTIARY`, `_BLACK` y `<INST>_HOVER_PRIMARY`, `_SECONDARY`, `_TERTIARY`) junto con la línea en blanco que lo separa.
3. En la sección «Institución» de cada entorno restante, ajusta el comentario `# | la institución en la que el software se encuentra desplegado, sea PAN, PS o TS.` para enumerar solo las incluidas, en orden de prioridad:
   - Con dos: `..., sea TS o PAN.`
   - Con una: `# | la institución en la que el software se encuentra desplegado: PS.`
4. En el README, retírala de la lista «Creado para las siguientes instituciones».
5. **Conserva sus recursos gráficos** (`public/assets/logos/logo-<INST>.png`, `public/assets/logos/logo-<INST>-inv.png` y `public/favicon-<INST>.ico`) para un posible uso esporádico, e infórmaselo al desarrollador.

Verifica que ningún entorno restante (excepto `.env.example`) ni el README mencionen las instituciones excluidas: busca `\b<INST>_`, `INSTITUCION_ID="<INST>"`, su dominio, su prefijo de base de datos y su nombre. Las únicas coincidencias aceptables son sus recursos gráficos, `.env.example` y la organización `tecnologicosuperior` en enlaces de GitHub, que no corresponde al dominio de TS.

## 4. Exclusión de los entornos del control de versiones
- En `.gitignore`, descomenta en este orden `# .env*` → `.env*`, `# !.env.encrypted` → `!.env.encrypted` y `# !.env.example` → `!.env.example`; las excepciones solo funcionan después de la regla. Elimina las líneas `.env.backup` y `.env.production`, que quedan redundantes.
- Ejecuta `git rm --cached` sobre `.env` y los `.env-<inst>` que aún existan; los archivos se conservan en disco. `.env.example` permanece rastreado: no contiene valores reales. Los entornos eliminados en la sección 3 se registran como borrados al hacer `git add -A`.
- **Entorno cifrado (siempre la institución por defecto)**: `.env.encrypted` debe contener siempre los valores de la institución por defecto. Las demás instituciones incluidas solo se usan localmente para probar valores o condiciones dependientes de la institución.
  - `env:encrypt` siempre lee `.env`; su opción `--env` busca archivos `.env.<entorno>` con punto, por lo que no sirve para `.env-<inst>`. Antes de cifrar, verifica que `.env` tenga exactamente el contenido de `.env-<DEFAULT>`; si contiene otra institución, pide al desarrollador restaurar la institución por defecto.
  - Con los entornos ya finalizados, ejecuta `php artisan env:encrypt`: genera una nueva clave, la imprime y crea `.env.encrypted`, que **sí** se rastrea gracias a la excepción.
  - Entrega la clave al desarrollador y pídele guardarla en un gestor de contraseñas. Nunca la escribas en el repositorio ni en ningún archivo del proyecto.
  - Explica el flujo de trabajo: se vuelve a cifrar solo cuando cambian los **valores de la institución por defecto** (actualizar `.env-<DEFAULT>`, copiarlo a `.env` y ejecutar `php artisan env:encrypt --key=<clave> --force`). Alternar `.env` con otra institución para pruebas locales **no** requiere volver a cifrar. Para restaurarlo en otro equipo: `php artisan env:decrypt --key=<clave>` (o la variable `LARAVEL_ENV_ENCRYPTION_KEY`), que produce el `.env` de la institución por defecto.
  - Los demás `.env-<inst>` incluidos permanecen locales y se comparten por un canal seguro.
- Verifica con `git check-ignore -v .env .env-<DEFAULT> .env.encrypted .env.example`: los dos primeros deben quedar ignorados por `.env*`, y `.env.encrypted` y `.env.example` deben coincidir con sus excepciones.
- **Remoto de la plantilla** (con confirmación): `git remote add template https://github.com/tecnologicosuperior/base.git` y `git remote set-url --push template DISABLED`, para evitar cualquier push accidental a la plantilla. Infórmale al desarrollador que este remoto permite reintegrar instituciones (sección 11) y comparar o incorporar mejoras de versiones posteriores de la plantilla.

## 5. Referencias al nombre en el código
- `config/app.php`: valor por defecto de `'name'` (`'Base Laravel'` → `'<Nombre>'`) y de `'url'` (`'http://localhost/base'` → `'http://localhost/<repo>'`).
- `config/session.php`: fallback del slug de la cookie (`'base'` → `'<repo>'`).
- `config/database.php`: fallback de `DB_DATABASE` (`'tecnologicosuper_base'` → `'<prefijo de la institución por defecto>_<repo_con_guiones_bajos>'`).
- `resources/js/app.js` (`THEME_KEY`) y `resources/views/components/theme-script.blade.php` (`localStorage.getItem(...)`): `'BaseLaravelTheme'` → `'<PascalName>Theme'`. Ambos valores deben ser idénticos.
- `package-lock.json`: `"name": "base"` → `"<repo>"`.
- `composer.json`: `name` (`tecnologicosuperior/base` → `tecnologicosuperior/<repo>`) y `description` (descripción breve del proyecto). Después ejecuta `composer update --lock`, ya que `name` forma parte del `content-hash` del lock, y `composer validate`.
- `.ai/rules/changelog.md`: URL de ejemplo `tecnologicosuperior/base/commits/v1.0.0` → `tecnologicosuperior/<repo>/commits/v0.1.0`.

## 6. Archivos de la plantilla
- Elimina `CHANGELOG.example.md`.
- Conserva `.env.example` como plantilla genérica: no le apliques las transformaciones de la sección 2 (sus valores permanecen vacíos o de ejemplo). No se ajusta en las secciones 3 y 11, se conserva con las tres instituciones incluidas.
- Reinicia `CHANGELOG.md` con su estructura mínima: `<a name="changelog-top"></a>`, `# Changelog`, `## Unreleased` y `<hr>`.
- Conserva `.gitattributes`, `.ai/rules/*`, este archivo y el contenido de demostración (`guia-estilos`, `swal-button` y la tarjeta del dashboard).

## 7. README
- Reemplaza el título por `# [<Nombre>](https://github.com/tecnologicosuperior/<repo>)`, de modo que el H1 enlace al repositorio del proyecto.
- Reemplaza el párrafo de ejemplo por la descripción, «Áreas» por las áreas indicadas y «Fecha de Creación» por la fecha actual en formato ISO 8601 (`AAAA-MM-DD`).
- **Conserva** `[Repositorio Base en GitHub (Acceso Privado)](https://github.com/tecnologicosuperior/base)` tal cual: es el único repositorio referenciado en esa sección.
- Autores:
  - Con un solo autor, la línea del autor actual se mantiene sin cambios.
  - Con más de uno, reemplaza esa línea por un encabezado `### Autores` con el autor actual sin el prefijo «Autor: » (`- [Sebastián Ospina - Cuenta Institucional GitHub](https://github.com/sebastianosp23)`), seguido de un ítem de lista vacío (`- `).
- **Conserva** el enlace de documentación del proyecto y el logo. Si TS no está incluida, cambia solo el archivo del logo `logo-TS-inv.png` por `logo-<DEFAULT>-inv.png`.
- Tecnologías: revisa las versiones instaladas (`composer show --direct`, `npm ls --depth=0`, `php -v`, `node -v`) y ejecuta `composer outdated --direct` y `npm outdated`. Si existen versiones más recientes, propón actualizarlas y aplícalas solo con confirmación; refleja las versiones finales en el listado.
- Elimina todas las líneas que inician con `--` (comentarios instructivos de la plantilla).
- Conserva los enlaces institucionales al manual de estilo y al proceso de creación de software y los créditos. En «Creado para las siguientes instituciones», deja solo las incluidas (ver sección 3).

## 8. Usuario inicial
En `database/seeders/DatabaseSeeder.php`, reemplaza los datos del usuario de prueba (`Test User`, `test@example.com`, `123`, `123`) por los recolectados, con `password` igual a `documento`. Conserva `sexo` (`Masculino`), `foto` y `role_id` (`1`, Administrador, el único rol).

El `email` se escribe según su dominio:

- **Con el dominio de la institución por defecto** (autocompletado o ingresado así), el seeder debe tomar el dominio de la institución activa, para que cada base de datos sembrada use el suyo: `'email' => '<usuario>@'.Str::after(config('mail.from.address'), '@')`, importando `Illuminate\Support\Str`. `MAIL_FROM_ADDRESS` deriva de `AWS_SENDER_EMAIL` (`<repo>@<dominio>`), que cada entorno define con el dominio de su institución.
- **Con cualquier otro dominio**, escríbelo literal: el mismo email se usará en todas las bases de datos.

## 9. Falsos positivos: nunca reemplazar
Reemplaza únicamente las ocurrencias explícitas de las secciones anteriores. No modifiques:

- «con base en», «# Base de Datos» y «base de datos» en comentarios, entornos o reglas (por ejemplo, `.ai/rules/models.md`).
- `database` en cualquier forma: el directorio, `SESSION_DRIVER=database`, `CACHE_STORE=database`, `APP_MAINTENANCE_STORE=database` o el nombre de variable `DB_DATABASE`.
- `--emphasis-base`, `--subtle-base` y «Base elements» en `resources/css/app.css`, y `text-base` en `resources/views/welcome.blade.php`.
- «Base 14 fonts» en `config/dompdf.php`, y expresiones como «layout base» o «Estilos base».
- Cualquier contenido de `vendor/`, `node_modules/`, `public/build/` y `storage/`.
- La referencia a `tecnologicosuperior/base` en el README, en el remoto `template` y en el mensaje de commit, que es intencional.
- La organización `tecnologicosuperior` en enlaces de GitHub, aunque TS esté excluida.
- `.env.example` en su totalidad, incluidos `mail@example.com` y los datos de las tres instituciones.

## 10. Revisión final, commit e historial
- Busca de nuevo con `(?i)base[ _-]?laravel|laravel[ _-]?base|\bbase\b|_base\b|mail@|BaseLaravelTheme`, excluyendo `vendor`, `node_modules`, `public/build` y `storage`. Cada coincidencia restante debe ser un falso positivo de la sección 9; informa el listado al desarrollador.
- **Bases de datos** (solo con confirmación): ofrece crear, migrar y sembrar la base de datos de cada institución incluida (`DB_DATABASE` de su `.env-<inst>`).
  - Con una sola institución, ofrece únicamente la suya.
  - Con más de una, presenta una lista de selección con la base de datos de cada institución incluida, todas marcadas por defecto, para que el desarrollador elija cuáles crear desde el inicio. Las no elegidas podrán crearse después con el mismo procedimiento.
  - Procedimiento:
    1. Ejecuta `php artisan config:clear` una vez, para que ninguna configuración en caché ignore el cambio de entorno.
    2. Por cada institución elegida, en orden de prioridad: copia su `.env-<inst>` a `.env` y ejecuta `php artisan migrate --seed --force --no-interaction`. Con `--force` y `--no-interaction`, Laravel crea la base de datos de MySQL si no existe.
    3. Si una base de datos ya existía con datos, no vuelvas a sembrarla: el usuario inicial fallaría por los índices únicos de `email` y `documento`. Infórmalo al desarrollador.
  - Al terminar, **siempre**, incluso si alguna migración falló, restaura `.env` con una copia de `.env-<DEFAULT>`. Verifica que coincidan, ya que `.env.encrypted` depende de ello.
  - Informa por cada institución el resultado y el email con el que quedó sembrado el usuario inicial (ver sección 8).
- Ofrece también, solo con confirmación: `npm run build`, `php artisan boost:install` (regenera `AGENTS.md`) y la vinculación del sitio en Herd si esta aún no se ha generado.
- Recuerda al desarrollador:
  - El enlace de documentación y el logo del README conservan sus valores por defecto y pueden cambiarse.
  - Debe completar el ítem vacío bajo «Autores», si aplica.
  - Debe guardar la clave de `.env.encrypted`.
  - Los recursos gráficos de las instituciones excluidas se conservaron, si aplica.
- **Historial**: revisa `git rev-list --count HEAD` y `git log -1 --format=%s`.
  - Si el único commit es el creado por GitHub a partir de la plantilla («Initial commit»), recomienda **reemplazarlo** en lugar de añadir otro, para que el setup sea el primer y único commit y los entornos y valores de la plantilla nunca queden publicados: `git add -A` (incluye `.env.encrypted`), `git commit --amend -m "Initial commit: Inicialización del proyecto <Nombre> a partir de tecnologicosuperior/base v<versión fuente>"` y `git push --force-with-lease origin master`, cada paso solo con confirmación explícita.
  - Si existen más commits, no reescribas el historial: sugiere un commit normal sin el prefijo «Initial commit: » («Inicialización del proyecto <Nombre> a partir de tecnologicosuperior/base v<versión fuente>») y advierte que los entornos permanecen en el historial anterior.
- Tras un force push, GitHub puede seguir sirviendo el commit reemplazado por su SHA durante un tiempo, aunque ninguna rama apunte a él. El riesgo es bajo en un repositorio privado y la `APP_KEY` regenerada lo cubre; si los entornos de la plantilla contenían credenciales reales (AWS, Nightwatch), recomienda rotarlas.

## 11. Reintegración de una institución
Úsala solo cuando se solicite, de forma independiente al setup inicial. La plantilla conserva rastreados los entornos de las tres instituciones, por lo que es la fuente para recuperarlas.

1. Si el remoto `template` no existe (por ejemplo, en proyectos creados antes de esta versión), agrégalo como en la sección 4. Después ejecuta `git fetch template`.
2. **Nuevo entorno**:
   - Copia el entorno actual de la **institución por defecto** del proyecto, para conservar las variables añadidas después del setup.
   - En la copia, reemplaza solo las líneas propias de la institución con los valores de `git show template/master:.env-<inst>`: el bloque `INSTITUCION_*` completo y los dominios de `AWS_SENDER_EMAIL`, `MAIL_TO_ADDRESS` y `MAIL_BCC_ADDRESS`.
   - Deriva los valores del proyecto para la nueva institución con las reglas de la sección 2: `HASHIDS_SALT=<PascalName><INST>`, `AWS_BUCKET=<repo>-bucket-<inst>`, `<repo>@<dominio>` y `DB_DATABASE=<prefijo de la institución>_<repo_con_guiones_bajos>`.
   - `APP_KEY`, `APP_NAME`, `APP_VERSION` y `APP_URL` se copian tal cual del entorno del proyecto.
   - El nuevo archivo queda ignorado automáticamente por `.env*`.
3. **Colores**: copia el bloque `<INST>_COLOR_*` / `<INST>_HOVER_*` del entorno de la plantilla en **todos** los entornos del proyecto, en la posición que le corresponde según el orden de prioridad.
4. **Referencias**:
   - Actualiza el comentario de la sección «Institución» en todos los entornos según el nuevo conjunto de instituciones (mismas reglas de la sección 3).
   - Agrega la institución a la lista del README, en orden de prioridad y con el nombre que figura en `git show template/master:README.md`.
5. **Recursos gráficos**: verifica que existan `public/assets/logos/logo-<INST>.png`, `public/assets/logos/logo-<INST>-inv.png` y `public/favicon-<INST>.ico`; restaura los faltantes con `git checkout template/master -- <ruta>`.
6. **Institución por defecto**: si la institución reintegrada tiene mayor prioridad que la actual por defecto (por ejemplo, TS cuando la actual es PAN), confirma el cambio con el desarrollador y, de aceptarlo:
   - Reemplaza `.env` por una copia del entorno de la nueva institución por defecto.
   - Vuelve a cifrar `.env.encrypted` desde él con la clave existente (`php artisan env:encrypt --key=<clave> --force`).
   - Actualiza el logo del README y el fallback de `config/database.php` a la nueva institución por defecto.
7. **Variables pendientes**: compara las claves del nuevo `.env-<inst>` con las de `git show template/master:.env-<inst>` y presenta al desarrollador dos listados, **solo con los nombres de las claves, nunca con sus valores**:
   - **Variables exclusivas del proyecto** (ausentes en la plantilla): se copiaron con los valores de la institución por defecto; el desarrollador debe revisar si requieren un valor propio para la institución reintegrada.
   - **Variables sin valor** en el nuevo entorno (`CLAVE=`, `CLAVE=""` o `CLAVE=null`; por ejemplo, `NIGHTWATCH_TOKEN`, `INSTITUCION_URL_RUT` o `INSTITUCION_LICENCIA`): el desarrollador debe completarlas tras la reintegración.

   Si alguna de ellas modifica `.env` mientras la institución reintegrada es la institución por defecto, recuerda volver a cifrar.
8. Verifica a la inversa de la sección 3: la institución aparece en todos los entornos, en el README y conserva sus recursos gráficos. Sugiere una entrada en la sección Unreleased del Changelog del proyecto: «Reintegración de la institución <INST>».