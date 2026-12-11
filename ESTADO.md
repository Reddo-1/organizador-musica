# Estado del proyecto

Traspaso para la próxima sesión de Claude Code, escrito el 2026-10-19 y puesto al día el 2026-12-11. CLAUDE.md tiene las reglas y el entorno; aquí va lo que se ha hecho, lo que falta y cómo usar Playwright MCP.

## Primero: abre la sesión en la carpeta del proyecto

El proyecto está en `/home/ricardo/desarrollo/proyectos_varios/organizador-musica`. Antes estaba en `~/proyectos_varios/organizador-musica`, y el 2026-12-01 Playwright MCP se volvió a registrar, en ámbito *local*, en la ruta nueva. Las herramientas de `.playwright-mcp/tools/` ya calculan su ruta y no hay que tocarlas. Si el proyecto se mueve otra vez, hay que repetir el registro de Playwright MCP y reubicar la BD de la demo (ver «Playwright MCP en este proyecto»).

- Si las herramientas `mcp__playwright__browser_*` no están, la sesión no está abierta en esta carpeta. Comprueba con `/mcp`, o con `~/.vscode-server/extensions/anthropic.claude-code-*/resources/native-binary/claude mcp list` desde la carpeta (el `claude` del PATH es el de Windows y mira otra configuración).
- La memoria automática va con la clave de la carpeta del proyecto: la de antes del traslado no se carga aquí. Lo que importa está en este archivo y en CLAUDE.md.
- El usuario es Ricardo: DJ de drum and bass (neuro, deep y techstep) que usa rekordbox en Windows. Escribe en español y trabaja por fases con la spec, comprobando él los «Hecho cuando».

## Qué está hecho

Las fases previa y 0–12 de SPEC.md están terminadas, cada una con su commit; las 13–15 están en «Plan en curso». `php artisan test` da 354 tests y 1294 aserciones en verde, sobre PostgreSQL (con Docker abierto). Desde Laravel 13.45, `PendingCommand` no cuenta como aserciones las expectativas `expectsOutput…` de los tests de comandos, aunque las sigue comprobando.

| Fase | Commit | Contenido |
|---|---|---|
| Previa | `bbc898f` | Skills de diseño, grill-me y Playwright MCP |
| 0 | `b7242d5` | Panel Filament 5 sin login, tema oscuro y navegación |
| 1 | `d89824c` | Modelo de datos, lectura de etiquetas (getID3), escaneo y exportación .m3u8 |
| 2 | `c0ffc01` | Escanear, Etiquetas y géneros (renombrar y fusionar), Ajustes |
| 3 | `0d61945` | Biblioteca, edición en bloque, reproductor con Range y AIFF vía ffmpeg |
| 4 | `2304443` | Clasificar: cola, ficha, 1–5 para la energía, Ctrl+Enter |
| 5 | `dd48c35` | Generar playlist, presets, setlist ordenable, exportar e historial (la setlist se quitó en la Fase 9) |
| 6 | `a8b37a9` | Copias diarias y «Copia ahora», `music:import-legacy`, mover la biblioteca |
| Docs | `575ab55` | README.md para instalar en otro PC |
| Usabilidad | ver `git log` | Recorrido completo con Playwright MCP (2026-10-20): arreglos y las mejoras de abajo |
| 7 | ver `git log` | Puesta a punto (2026-12-01): herramientas de Playwright sin ruta escrita, demos reubicadas, versiones menores al día y un test intermitente arreglado |
| 8 | ver `git log` | PostgreSQL 18 en Docker (2026-12-02): `compose.yaml`, `unaccent`, `pg_trgm`, collation ICU, copias con `pg_dump` y `music:restore` |
| 9 | ver `git log` | Organizar, no montar sets (2026-12-06): Biblioteca de inicio, Generar simplificado y «Exportar todas» |
| 10 | ver `git log` | Pulido visual (2026-12-06): 23 cambios aprobados antes de tocar nada, sin TailAdmin ni lógica nueva |
| 11 | ver `git log` | Reproductor (2026-12-10): wavesurfer.js, carátula, volumen bajo, autoplay y Espacio/←/→ |
| 12 | ver `git log` | Datos de rekordbox (2026-12-11): importar el XML, origen de BPM y key, cues sobre la onda y color |

Sin comprobar, porque en este PC no se puede:
- Que rekordbox importe el `.m3u8` (Fase 5). El archivo sí está verificado: CRLF, UTF-8, orden y rutas de Windows.
- El `musica.db` real de la versión Python (Fase 6). La importación está probada con una base de datos que sigue el esquema de SPEC §5.11. Si la real tiene otras columnas, el comando dice cuál falta.
- Un XML real de rekordbox (Fase 12). Solo se ha probado con XML inventados que siguen su formato; qué mirar está en «Pendiente».

El 2026-12-09 el usuario pidió borrar todas las capturas de `.playwright-mcp/capturas/` y no enseñarle más: las que hagas son para tu revisión y se borran al acabar (ver «Playwright MCP en este proyecto»). Las tres imágenes de `docs/screenshots/` son del README y siguen en git.

## Plan en curso: Fases 7–15 (2026-12-01)

Están en SPEC.md §8, con su «Hecho cuando». Salen del documento «Plan — App de música (rehacer)», revisado con el usuario en tres rondas de preguntas. En resumen:

| Fase | Contenido | Estado |
|---|---|---|
| 7 | Puesta a punto: Playwright MCP y herramientas en la ruta nueva, versiones menores y modelo | Hecha (2026-12-01) |
| 8 | PostgreSQL en Docker, con sus funciones propias (unaccent, pg_trgm, ICU) | Hecha (2026-12-02) |
| 9 | Organizar, no montar sets: Biblioteca de inicio, Generar simplificado y «Exportar todas» | Hecha (2026-12-06) |
| 10 | Pulido visual, sin TailAdmin | Hecha (2026-12-06), a falta de que el usuario la revise entrando en la demo |
| 11 | Reproductor con wavesurfer.js, volumen bajo y autoplay | Hecha (2026-12-10), a falta de que el usuario la revise entrando en la demo |
| 12 | Importar el XML de rekordbox | Hecha (2026-12-11), a falta de probarla con el XML real y de que el usuario la revise entrando en la demo |
| 13 | Tabla subgénero × percusión | — |
| 14 | Calidad: transcodes, LUFS, espectrograma y duplicados | — |
| 15 | Conector de IA y Revisión; la medición se hace en el PC de la música | — |

## Modelo de Claude Code y consumo (2026-12-01)

El usuario usa el plan Pro, sin clave de API, y quiere gastar poco límite.
- **Modelo:** `opusplan` (Opus 5.5 en modo plan y Sonnet 5.5 al ejecutar), en `.claude/settings.local.json`, que no va en git.
- **Esfuerzo:** medio, que es el valor por defecto en los modelos 5.5.
- **Explore:** el agente Explore usa Haiku (`.claude/agents/Explore.md`); con suscripción, usaría Opus.
- **Fable 5.2:** no se usa, porque en Pro se paga aparte con créditos.
- **Hábitos:**
  - una fase por sesión y `/clear` entre fases;
  - se comprueba en una ventana de Chrome con el MCP, sin enseñar capturas, y el usuario revisa entrando en las URLs;
  - `/code-review` en nivel medio;
  - ningún subagente que no haga falta.

## Decisiones que no están en la spec

- **Desarrollo en WSL, no en Windows con Herd.** El PC con la música es otro, Windows con Herd. Todo lo propio de un PC va en `.env` o en Ajustes. README.md explica la instalación allí.
- **PHP 8.4 o superior (decidido el 2026-12-02).** `composer.json` pide `^8.4`, y README y SPEC (§2 y «Cómo usar este documento») lo dicen igual. Es lo que `composer.lock` ya exigía desde antes de la Fase 7 (Symfony 8 y Pest 5 piden 8.4.1 o más), así que en el PC con la música hace falta PHP 8.4 o superior.
- **PostgreSQL 18 en Docker (Fase 8, 2026-12-02).**
  - `compose.yaml` levanta `postgres:18` (contenedor `organizador-db`; datos en el volumen `organizador-musica_db-data`) con dos bases: `organizador`, la de la app, y `organizador_test`, la de los tests. El puerto es el **5433**, solo en 127.0.0.1, porque el usuario ya tiene otro PostgreSQL en el 5432. `composer setup` lo arranca con `docker compose up -d --wait`.
  - La migración `enable_postgres_features` activa `unaccent` y `pg_trgm` y crea la collation ICU `und_ci_ai` (no determinista, `und-u-ks-level1`): iguala mayúsculas, tildes, ñ y NFC con NFD. La usan las columnas `name` de géneros, etiquetas y presets, así que el código no normaliza esos nombres. La búsqueda de temas sin tildes es el scope `Song::matchingText()` (`unaccent(col) ilike unaccent(?)`), que usan la tabla de Biblioteca, la búsqueda global de la barra superior (`SongResource::applyGlobalSearchAttributeConstraints()`), Clasificar y la tabla «Temas que faltan» de Escanear. El historial de Playlists busca por nombre con la búsqueda normal de Filament, que sí distingue tildes.
  - `pg_trgm` está activado pero sin usar: lo estrena la Fase 14 (duplicados).
  - **Copias.** `BackupManager` ejecuta `pg_dump` dentro del contenedor con `docker exec` (SQL plano, `music_AAAA-MM-DD.sql`), y `music:restore` lo carga con `psql --single-transaction`: todo o nada. Usa el binario de `DOCKER_BINARY` y el contenedor de `DB_CONTAINER`, de `.env`. En este PC (WSL) vale `docker.exe`, que siempre está; `docker` y `docker compose` solo funcionan desde que Docker Desktop tiene activada la integración con WSL (2026-12-02). Si la copia falla (no se encuentra el binario de `DOCKER_BINARY` o el contenedor de `DB_CONTAINER` no existe), la app abre igual, lo deja en el log y reintenta la copia diaria una vez por hora. Con Docker cerrado no hay base de datos y la app no abre; desde WSL se puede abrir con `powershell.exe Start-Process "C:\Program Files\Docker\Docker\Docker Desktop.exe"` y esperar a que `docker.exe inspect -f '{{.State.Health.Status}}' organizador-db` diga `healthy`.
  - **La BD de antes.** `database/database.sqlite` (la que usaba el usuario en los puertos 8000 y 8001) se borró el 2026-12-02, a petición suya: tenía 57 temas escaneados sin energía, rol ni notas, 16 etiquetas y 2 playlists. No hay comando para llevar clasificaciones de SQLite a PostgreSQL. SQLite solo se usa ya para leer el `musica.db` de la v1. Las copias `.sqlite` de `storage/app/backups` se ignoran. En este PC quedan sin borrar, porque no se pidió, `storage/app/backups/music_2026-10-20.sqlite` y los `.sqlite` de pruebas anteriores a la Fase 8 en `.playwright-mcp/` (`empty/`, `import/` y `worst.sqlite`), que ninguna herramienta usa ya.
- **Restos del proyecto anterior (pedido por el usuario el 2026-12-02).** Si un PC tiene restos de una versión anterior, se eliminan todos antes de instalar; el README lo explica en «Si ya tenías una versión anterior». Son: `database/database.sqlite` (y sus `-wal` y `-shm`), las copias `.sqlite` de `storage/app/backups`, un `.env` que apunte a SQLite (`composer setup` solo crea `.env` si falta, y con ese `migrate` falla en `enable_postgres_features`) y lo que quede de la versión en Python, con su `musica.db`. Salvedades: importa ese `musica.db` con `music:import-legacy` y comprueba el resultado antes de borrarlo; no toques nunca los audios, la carpeta de música ni los `.m3u8` ya exportados; y si dudas de que algo sea un resto, pregunta antes de borrarlo.
- **Rutas.** La BD guarda rutas de Windows (`C:\…`). `App\Support\LocalPath` es el único sitio que las traduce a `/mnt/c/…` en WSL. Se detecta solo; `MUSIC_WSL` en `.env` lo fuerza.
- **Añadidos para poder llevar la app a otro PC**: `music:relocate-folder {antes} {ahora}` y la sección de Ajustes «Mover la biblioteca» (`LibraryRelocator`). El usuario pidió que la app fuera «escalable/transferible».
- **Inicio (Fase 9).** Biblioteca se sirve en `/` (`SongResource::getRoutePrefix()` devuelve `''`, y los nombres de ruta no cambian); su ficha de edición está en `/biblioteca/{record}/edit` y «Generar playlist» en `/generar`. `/biblioteca` redirige a `/` conservando la query, para que sigan funcionando los enlaces con filtros. `SongResource::getUrl('index', [...])` da ahora `http://host?filters[...]`, sin barra antes de la `?`: es válido, y los tests lo comparan con `toStartWith(url('/'))->toEndWith('?filters…')`. El orden del menú es Biblioteca, Clasificar, Generar playlist, Playlists, Escanear, Etiquetas y Ajustes.
- **Elegir carpeta.** Un navegador no da la ruta absoluta de una carpeta (`webkitdirectory` solo da rutas relativas), así que el botón de carpeta de los campos de Escanear y Ajustes abre un explorador propio: `FolderBrowser` (servicio) + `App\Livewire\FolderPicker` + el trait `App\Filament\Concerns\PicksFolders`. Lista unidades y carpetas del PC donde corre la app (en WSL, `/mnt/x` se ve como `X:\`), solo nombres de carpetas.
- **Pedido por el usuario el 2026-10-20:** contenido a todo el ancho (`maxContentWidth(Width::Full)`), ▶ en cada fila de Biblioteca con un reproductor fijo abajo (`filament.songs.dock`), formato del archivo (MP3/AIFF…) junto al título en Biblioteca y en la setlist, «Generar» encima de los filtros con su atajo Ctrl+Enter a la vista (los dos se fueron con el botón en la Fase 9), «Clasificar los nuevos» tras un escaneo y el número de temas de cada etiqueta enlazado a la Biblioteca filtrada.
- **README** (2026-10-20): pensado para cualquiera que llegue al repo, lo más sencillo posible. Las capturas de `docs/screenshots/` salen de la demo con los artistas cambiados por nombres inventados, para no atribuir temas falsos a artistas reales.
- **Descartado por el usuario (2026-10-20):** Espacio para reproducir y autoplay en Clasificar, y atajos de teclado para el rol. El 2026-12-01 decidió recuperar Espacio y el autoplay, con un interruptor, en la Fase 11. Los atajos para el rol siguen descartados.
- **Organizar, no montar sets (2026-12-01).** El usuario no quiere montar setlists con la app, solo organizar la música (por ejemplo, subgénero neurofunk y percusión 2step). Por eso se descartaron «Siguiente tema» y «Encadenar por key», y en la Fase 9 Generar perdió la curva de energía, el orden y el editor de la setlist.
- **Generar y «Exportar todas» (Fase 9, 2026-12-06).** Decidido con el usuario: se quitan «Nº de temas» y el botón «Generar» (el resultado es en vivo, por artista y título, y se exporta siempre todo lo que cumple los filtros), y el historial de Playlists recibe una entrada al guardar o descargar el `.m3u8` desde Generar; «Exportar todas» no añade entradas. El resto son interpretaciones mías, por si el usuario quiere cambiarlas:
  - **Servicios.** `PlaylistGenerator` (`songs`, `preview`, `generate`, `defaultName`), `PlaylistEditor` (solo `duration`, `export`, `m3u8` y `songs`) y `PresetExporter` (`exportAll`, con `App\Data\PresetExport` como resultado). Se borraron el componente `App\Livewire\PlaylistEditor` y sus vistas.
  - **Historial.** Una playlist con el mismo nombre, sin distinguir mayúsculas (sí tildes), se actualiza en vez de repetirse, igual que el archivo. Sin nombre, vale «Playlist AAAA-MM-DD», y si ya existe, «Playlist AAAA-MM-DD (2)», para no pisar la de otro guardado del mismo día. Ya no se puede renombrar ni reordenar una playlist: se abre en solo lectura (`ViewPlaylist`, con Guardar, Descargar y Borrar). Si falla la escritura del `.m3u8`, la playlist queda en el historial y se avisa.
  - **Exportar todas.** Es una acción de la cabecera de Generar, visible solo si hay presets. Se salta los presets que no dejan ningún tema y lo avisa; si dos presets dan el mismo nombre de archivo, el segundo lleva « (2)»; los fallos de un archivo no paran los demás. No toca el historial, así que una playlist del historial con el nombre de un preset puede quedar desfasada respecto al archivo, y «Guardar .m3u8» desde ella devuelve su contenido antiguo.
  - **Página.** Muestra los 100 primeros temas (`GeneratePlaylist::SHOWN`) y dice que el `.m3u8` lleva todos. Elegir un preset pone su nombre a la playlist; guardar un preset, no. Los botones de guardar y descargar van arriba del panel de resultados, que es *sticky* en pantallas anchas.
  - **Comprobado y sin comprobar.** Recorrido con Playwright en la demo, a 1440 px en oscuro y en claro y break-ui con la instancia de casos límite a 390 y 1440 px. Sin comprobar, porque en este PC no se puede: que rekordbox importe los `.m3u8` de «Exportar todas» (el formato lo cubren los tests).
  - **La demo** (`organizador_demo`) quedó con presets y playlists de prueba de esta fase.
- **Pulido visual (Fase 10, 2026-12-06).** El usuario aprobó la lista de 23 cambios antes de empezar y decidió cuatro cosas: ocultar por defecto Género, Descubierta y Falta en Biblioteca (la ruta ya lo estaba; se activan con el botón de columnas), la key en gris (sin colores Camelot) y «Alguna»/«Todas» en Generar, con su significado en la ayuda del `?`. Sin dependencias, servicios ni lógica nueva. Lo que no es obvio:
  - **Biblioteca.** El resumen es una línea («40 temas · 28 con energía · 12 por clasificar →»; «no encontrados» solo si los hay), así que **ya no se muestra «con percusión»** y SPEC §5.6 se cambió a eso. `LibraryStats` sigue calculando `withPercussion`, sin usarlo (lo puede aprovechar `music:pending` de la Fase 15 o quitarse). Artista y título van en una sola celda (`filament/tables/columns/identity.blade.php`) y las etiquetas, máx. 2 + «+N». Bajo 640 px las filas son de dos líneas, y por eso cada fila lleva dos `<select>` de rol (partial `filament/tables/partials/role-select.blade.php`) que el CSS alterna según el ancho. `ListSongs` lanza `app-row-saved` al guardar energía o rol y la fila hace un destello de 600 ms.
  - **Clasificar.** La cola se pliega bajo `lg` («Cola · N pendientes»); desde `lg` el botón sale del orden de tabulación y quita `aria-expanded`. La barra de acciones es `fixed` y plana, y confirma con «Guardado ✓». No se tocó el reproductor ni los atajos.
  - **Generar.** Los `Slider` son finos, con la burbuja de valor dentro de la tarjeta. Subgénero y Percusión van sin cajas anidadas y con un selector de «Alguna»/«Todas». En pantallas bajo `xl` hay una barra fija abajo con «N temas · Ver resultados» (`.app-counter-bar`), que se vuelve `inert` mientras el resultado se ve.
  - **Etiquetas, Playlists y Ajustes.** Pestañas a la izquierda y con ancho máximo, nombre de etiqueta con el color de su categoría, cabeceras numéricas pegadas a su columna. Ajustes: «Guardar» pasa a la cabecera (`saveSettings`, Ctrl/Cmd+S) y `save()` queda como está.
  - **Movimiento.** Todo entre 120 y 200 ms con ease-out, solo `transform`, `opacity`, color y fondo; `:active` a `scale(.97)` y `hover` solo con ratón (`@media (hover: hover)`). La regla global de `prefers-reduced-motion` recorta animaciones y transiciones. Ctrl+Enter no anima.
  - **Comprobado.** Recorrido en la demo y break-ui con la instancia de casos límite (`scrollWidth` igual al ancho en las ocho pantallas a 1440 y 390 px). Pendiente: que el usuario lo revise entrando en la demo (8765) y en la de casos límite (8766), que es el «Hecho cuando» de la fase.
- **Reproductor (Fase 11, 2026-12-10).** El usuario decidió el volumen inicial (deslizador al 25 %; el volumen real es posición²) y el autoplay (activado), los dos recordados en `localStorage` (`app.player.volume` y `app.player.autoplay`). El resto lo propuse en el plan y lo aprobó. Lo que no es obvio:
  - **Piezas.** `resources/js/player.js` (`Alpine.data('appPlayer')`, entrada propia de Vite cargada con un render hook; wavesurfer entra con `import()`), la tarjeta `filament/songs/player.blade.php`, el dock `filament/songs/dock.blade.php` y los parciales de `filament/songs/partials/`. Servicios: `WaveformPeaks`, `SongCover` y `SongPlayback`, con la caché común en `App\Support\SongCache`.
  - **Onda y carátula.** Se calculan la primera vez que se abre el tema y quedan en `storage/app/peaks` y `storage/app/covers` (`{id}-{mtime}`; una marca `.none` si no hay carátula). Un archivo que ffmpeg no sabe leer se reintenta en cada visita y se anota en el log. Sin ffmpeg, la onda es una línea plana en la que también se puede saltar.
  - **wavesurfer 7.12 (`~7.12.12`).** La 8.x no está autorizada y cambia la API.
  - **Autoplay** solo al pasar de tema en Clasificar (`Classify::startsPlaying()`), nunca al abrir la página, al buscar o al cambiar de vista.
  - **Atajos.** No actúan mientras se escribe, con un modal abierto ni con el foco del teclado en el volumen (ahí las flechas mueven el deslizador). Tras usar con el ratón el volumen o el interruptor, sueltan el foco para que Espacio, ← → y 1–5 sigan valiendo. Con el foco del teclado en el interruptor, Espacio lo cambia.
  - **Revisión de código** (nivel medio): arreglados tres fallos y el interruptor; sin tocar, a propósito, que las peticiones de onda de temas ya pasados no se cancelan (decodificar 3 minutos tarda 0,2–0,3 s aquí y cancelar en el navegador no para ffmpeg) y que no se recuerda un fallo de ffmpeg.
  - **Comprobado** en la demo y con break-ui en la de casos límite (sus temas no tienen archivo: allí se ven el aviso de «No se encuentra» y los nombres largos, no la onda). Pendiente: que el usuario lo revise, y el AIFF y la fluidez en el PC con la música.
- **Datos de rekordbox (Fase 12, 2026-12-11).** Qué hace está en SPEC §5.12. El usuario decidió cuatro cosas: ← y → siguen saltando 16 compases y **Mayús+← / Mayús+→** van de cue en cue; el BPM y la key de la v1 cuentan como de etiquetas (rekordbox los sustituye); el color filtra en Biblioteca y en Generar (y por tanto en los presets y en «Exportar todas»); y el XML real lo comprobará en el otro PC. El resto lo propuse en el plan y lo aprobó. Lo que no es obvio:
  - **Corregido a mano** es cambiar el BPM o la key en el formulario (Clasificar o la ficha). `SongEditor::save()` recibe además lo que el formulario mostraba (`$shown`), y no escribe BPM, key ni año de descubrimiento si no se han tocado: así una ficha abierta antes de importar no deshace la importación ni la marca como manual.
  - **Antes de esta fase** no se guardaba el origen: la migración marca como `tags` todo BPM y key que hubiera, así que una corrección a mano anterior se sustituye al importar. En el PC con la música no afecta si se instala de cero.
  - **Color.** Los nombres y hex de rekordbox están en `App\Enums\RekordboxColor`; el color de Filament de cada uno, en `Palette::rekordbox()`, y el punto lo pinta `App\Support\ColorDot`.
  - **Cues.** Capa propia (`filament/songs/partials/cues.blade.php`, `.app-cues`), sin el plugin de regiones de wavesurfer. Limitación: si dos hot cues están casi en el mismo punto, la letra de la segunda tapa la primera (con el ratón o el foco encima, sube; Mayús+← → pasa por las dos).
  - **Pequeños añadidos al plan:** el punto de color también sale en los resultados de Generar y de una playlist, el sello entra en la búsqueda de temas y el texto del buscador es «Tema, sello, key o ruta».
  - **Comprobado** en la demo y con break-ui en la de casos límite, a 1440 y 390 px, en oscuro y en claro, incluido que una corrección a mano sigue tras reimportar un XML distinto. Las cues sobre la onda, solo en la demo (los temas de casos límite no tienen archivo). Pendiente: que el usuario lo revise.
- **Diseño.** Estilo «true-black flat» (`.taste-skill/direction.json`): fondo #000, tarjetas #111 y paneles anidados #2a2a2a. El violeta queda para las acciones principales. Los colores de energía, roles y categorías están en `app/Support/Palette.php`.

## Playwright MCP en este proyecto

Configuración en `~/.claude.json`, en el proyecto: `"/mnt/c/Program Files/nodejs/node.exe"` con `C:\Program Files\nodejs\node_modules\npm\bin\npx-cli.js @playwright/mcp@latest --output-dir \\wsl.localhost\Ubuntu\home\ricardo\desarrollo\proyectos_varios\organizador-musica\.playwright-mcp`. Para registrarlo de nuevo, desde la carpeta del proyecto: `claude mcp add-json playwright '<json>' --scope local`, con el binario de la extensión de VS Code.

- Si el servidor no conecta (`CONNECT_TIMEOUT`, pasó el 2026-12-11), reintenta con `/mcp`. Si sigue igual, se puede lanzar el mismo servidor desde un script como `pw.mjs`, pero sin `--headless`, para que haya ventana.
- Abre el Chrome de Windows **con ventana** (sin `--headless`) y con perfil persistente: el usuario lo ve. Si da «browser is already in use», hay otra ventana de Chrome del MCP abierta; ciérrala o llama a `browser_close`.
- Chrome en Windows llega a los servidores de WSL por `http://localhost:PUERTO`, aunque estén escuchando en 127.0.0.1.
- **Nunca uses la instancia del usuario** (`php artisan serve` desde su terminal, puertos 8000 u 8001, con la base `organizador`) para nada que escriba. En una fase anterior un clic de prueba en «Escanear» escribió ajustes y un escaneo en su BD. Usa las instancias de demostración. Arráncalas con Bash y `run_in_background`; cada una tiene su propia BD, música y storage:
  - `.playwright-mcp/tools/serve-demo.sh`: http://localhost:8765, con la base `organizador_demo` y 40 temas: los audios de `tests/Fixtures/audio` y 30 copias sin etiquetas con nombres «NN - Artista - Título» repartidas en subcarpetas. Para rehacerla: `.playwright-mcp/tools/demo.sh` (borra y crea la base con `fresh-db.sh`), y después escanea `.playwright-mcp/demo/music` desde la UI o con `DB_DATABASE=organizador_demo LARAVEL_STORAGE_PATH=… php artisan music:scan .playwright-mcp/demo/music`. La BD guarda rutas absolutas: si el proyecto cambia de carpeta, sigue con las viejas. Para conservar su clasificación, ejecuta `music:relocate-folder {vieja} {nueva} --force` con el `DB_DATABASE` y el `LARAVEL_STORAGE_PATH` de la demo, pon la carpeta nueva en Ajustes y escanea; si no importa, rehazla con `demo.sh`.
  - `.playwright-mcp/tools/serve-worst.sh`: http://localhost:8766, con la base `organizador_worst` y 500 temas de casos límite. Para rehacerla: `.playwright-mcp/tools/worst.sh`.
  - Las dos tienen datos de rekordbox inventados. Los XML son `.playwright-mcp/demo/rekordbox.xml` y `.playwright-mcp/worst-storage/rekordbox.xml`, y se rehacen con `DB_DATABASE=organizador_demo php .playwright-mcp/tools/rekordbox-xml.php demo {salida.xml}` (o `organizador_worst` y `worst`).
  - Las dos bases viven en el mismo contenedor que la de la app (hace falta Docker abierto). `.playwright-mcp/tools/fresh-db.sh nombre` borra y crea una base vacía, y se niega con `organizador` y `organizador_test`.
  - `LARAVEL_STORAGE_PATH` separa el storage de cada instancia. Sin él, las copias diarias y las previews de las demos acaban en el `storage/` del proyecto.
- **Capturas solo para ti (decidido el 2026-12-09).** Puedes hacer capturas para revisar tú, pero no se las enseñes al usuario ni las guardes por fases: bórralas al acabar. Al terminar una fase con UI, dile en qué URLs entrar para revisarla (él recuerda cómo estaba antes) y deja arrancada la demo que haga falta. No pases `filename` a `browser_take_screenshot`: se resolvería contra una ruta de Windows que no existe. Se guardan solas como `.playwright-mcp/page-<fecha>.png`.
- **Comprobación de cada fase con UI:** con las herramientas `mcp__playwright__browser_*`, que abren una ventana de Chrome (no con `pw.mjs`, que va sin ventana): `browser_resize` a 1440×900 y a 390 px, en oscuro y en claro, mirando con `browser_snapshot` y `browser_evaluate`. El tema se cambia con `localStorage.setItem('filament:theme:mode', 'light' | 'dark')` y recargando. Para break-ui, mira también 390 px y que `document.documentElement.scrollWidth` no pase del ancho de la ventana.
- **Selectores útiles:** notificaciones `.fi-no-notification` (filtra por texto), modales `.fi-modal-window`, filas `.fi-ta-row`, temas de Generar y de una playlist `.app-songlist-item`, panel de resultados `.app-results-sticky` y cuerpo `.app-results-body`. Los `ToggleButtons` no son `role=button`: usa `getByText('…', { exact: true })`.
- **Ancho de la ventana (pedido por el usuario el 2026-12-10): que la página ocupe todo el navegador.** `browser_resize` fija un ancho emulado que no sigue a la ventana. Después de medir a 1440 o 390 px: `browser_close`, `browser_navigate` y maximizar por CDP (`page.context().newCDPSession(page)`, `Browser.getWindowForTarget` y `Browser.setWindowBounds` con `windowState: 'maximized'`).
- **`browser_run_code_unsafe` corre fuera de la página.** `document` no existe ahí: usa `page.evaluate(() => …)`.
- **`pw.mjs`, solo para automatizar sin pantalla (no para comprobar una fase):** `. ~/.nvm/nvm.sh && node .playwright-mcp/tools/pw.mjs pasos.json carpeta-salida/`. Lanza el mismo servidor MCP sin ventana y aislado, y ejecuta una lista de pasos `{tool, args, save, print, max}`; hay ejemplos en `tools/steps/`. Los scripts de `tools/` calculan la ruta del proyecto desde su propio archivo (`pw.mjs` saca la ruta de Windows de la salida con `wslpath -w`), así que se lanzan desde cualquier carpeta. Cada ejecución es un navegador nuevo, así que el estado de sesión (`#[Session]`, el borrador de Generar) no pasa de una a otra.
- `.playwright-mcp/` está en `.gitignore`: las herramientas y las demos solo existen en este PC.

## Entorno de este PC (resumen; el detalle está en CLAUDE.md)

- En cada shell: `export PATH="$HOME/.config/herd-lite/bin:$PATH"; . ~/.nvm/nvm.sh`.
- Tests con salida legible: `env -u CLAUDECODE -u AI_AGENT php artisan test --colors=never`. Dentro de Claude Code, Pest detecta el agente y escribe JSON.
- El `.env` de aquí tiene `FFMPEG_BINARY=/home/ricardo/.local/bin/ffmpeg`. Sin él, el test del AIFF se salta.
- Docker Desktop tiene que estar abierto para la app y para los tests. Si el contenedor no está arriba: `docker compose up -d --wait`.
- Tras tocar CSS o vistas con clases nuevas: `npm run build`.
- Versiones menores: `composer update` y `npm update --ignore-scripts` (como en `composer setup`); después `npm run build` y los tests. Con la red de GitHub lenta, mira la trampa de `composer update` más abajo.

## Trampas de Filament 5 y Livewire 4 que ya costaron tiempo

- Los datos de `View::make()->viewData()` se cachean con el schema: pasa un closure y, si el registro cambia, `unset($this->cachedSchemas['content'])`.
- Una acción pintada a mano en Blade no comprueba su visibilidad: envuélvela en `@if ($action->isVisible())`.
- `Actions::make()->alignEnd()` usa row-reverse: la primera acción del array queda a la derecha.
- En una página, `$view` choca con la vista de Filament (por eso existe `$queueView` en Clasificar).
- `ToggleButtons` no deja deseleccionar; los `Slider` en dos columnas se solapan, así que van en una y con `markAsRequired(false)`.
- Para testear acciones dentro del schema `content`: `TestAction::make('x')->schemaComponent('clave', schema: 'content')`, y dale `->key('clave')` al `Actions`.
- Los tests corren sobre `organizador_test` (`phpunit.xml` lo fuerza, y `TestCase` se niega a arrancar si la base por defecto no tiene `_test` en el nombre, para no borrar la de la app). RefreshDatabase envuelve cada test en una transacción que `pg_dump` y `psql`, que son otra sesión, no ven; y `CREATE DATABASE` no cabe en una transacción. Por eso los tests de copias reales usan bases propias (`scratchDatabase()` y `useDatabase()` de `tests/Pest.php`, que las borra al terminar), y hay que devolver la conexión por defecto a `pgsql` antes del rollback: lo hace el `afterEach` global de Feature.
- `Process::assertRanCount()` no existe en la fachada (el método es protegido): usa `Process::assertRanTimes(fn () => true, N)`.
- `$this->components->error()` de un comando colapsa los espacios dobles y añade un punto final: ajusta a eso `expectsOutputToContain`.
- Con `Table::searchUsing()`, Filament separa el texto con `str_getcsv`: una frase entre comillas cuenta como una palabra. `Song::matchingText()` hace lo mismo.
- La búsqueda por columna de Filament 5 en PostgreSQL no usa `ILIKE`, sino `lower(col::text) like ? escape '!'`, y eso sí funciona con la collation no determinista `und_ci_ai`: por eso la tabla de Etiquetas ignora tildes y mayúsculas sin código propio. PostgreSQL 18 rechaza `ILIKE` (y `~*`) sobre columnas con esa collation («nondeterministic collations are not supported for ILIKE»): en una consulta propia sobre `name` de géneros, etiquetas o presets usa `like`.
- En PHP, el spread `[...$a, 800 => …]` renumera las claves enteras: usa `array_replace`.
- No uses `pkill -f` con un patrón que también aparezca en tu propio comando: mata tu propio shell. Mata por PID.
- `composer update` con la red de GitHub lenta: si la descarga de un paquete agota el tiempo (300 s), Composer pasa a clonar el repositorio entero (`git clone --mirror` de `laravel/framework`) y no acaba. En ese momento `composer.lock` ya está escrito y `vendor/` sigue intacto: para el proceso por PID y ejecuta `composer install`, que descarga lo que falta.
- `#[Session]` guarda el estado de Generar entre visitas: cualquier rango que venga de la sesión o de un preset pasa por `withDefaults()`, que lo ajusta a los límites actuales. Un rango `null` deja el Slider sin tiradores.
- Una rejilla (`display: grid`) con una ruta sin cortes dentro crece hasta su ancho: dale `grid-template-columns: minmax(0, 1fr)`.
- El selector de Filament (`select.js`) se carga en diferido: justo después de cargar, un Select con valor puede salir vacío.
- wavesurfer con un `<audio>` propio (`media`): hay que darle `url`, `peaks` y `duration` ya al crearlo y cargar siempre con el `src` actual del elemento; sin picos descarga el archivo entero para decodificarlo y le cambia el `src`.
- wavesurfer pinta el progreso con `source-in` sobre la onda, así que `progressColor` hereda la transparencia de `waveColor`: la onda (`--app-wave`) va en un color opaco.
- El botón «–» de energía deja `"0"` en `$wire.data.energy`, que en JavaScript es verdadero: compara con `Number(...)`.
- `SongFactory` mete un artista al azar en la ruta por defecto, aunque le pases otro `artist`. En un test que busque por nombre de artista o de carpeta, da siempre un `path` explícito: así fallaba 1 de cada 8 veces «it narrows the view by artist, title or path». Lo mismo con `musical_key`, que es al azar (24 valores): en un test que busque por key, dale una fija a los demás temas (fallaba 1 de cada 24 veces «finds text in songs word by word»). Y `Song::query()->limit(N)` sin `orderBy('id')` no tiene orden fijo en PostgreSQL tras un `UPDATE`: ordena siempre (fallaba «brings the history up to date…» de Generar).

## Pendiente

1. **En el PC con la música:** si tiene restos de una versión anterior, eliminarlos todos (mira «Restos del proyecto anterior»: los de la app, antes de instalar; el `musica.db` de Python, después de importarlo); instalar Herd, clonar https://github.com/Reddo-1/organizador-musica, `composer setup`, poner `FFMPEG_BINARY` en `.env` con la ruta a su `ffmpeg.exe`, `php artisan music:import-legacy "C:\…\musica.db"`, Escanear y elegir en Ajustes la carpeta de playlists. Luego comprobar que rekordbox importa un `.m3u8`, y los que escribe «Exportar todas». Desde la Fase 8 hace falta además Docker Desktop abierto: `composer setup` arranca PostgreSQL con `docker compose up -d --wait`. Si allí hay otro PostgreSQL en el 5433, cambia `DB_PORT` en `.env` antes. Más adelante, el usuario traerá:
   - para la Fase 15: una copia de `musica.db`, el código y el documento de percusión del chat (`claude/patrones-percusion-dnb.md`), una clave de AcoustID, un token de Discogs y Claude Code instalado en ese PC.
2. **Probar la Fase 12 con el XML real**, en el PC con la música: en rekordbox, *Archivo → Exportar colección en formato xml*; elegirlo en Ajustes → rekordbox e «Importar ahora». El XML es privado y el repo es público: no se copia al repo. Comprobar:
   - que las rutas de `Location` emparejan con las de los temas (si la música está en otra carpeta, antes «Mover la biblioteca»);
   - la notación de `Tonality` (que las keys salgan en Camelot);
   - que los hex de `Colour` den el color que se ve en rekordbox;
   - que las cues caigan en su sitio, en un MP3 y en un AIFF.
3. **Skills en el otro PC:** `.claude/skills/` no está en el repo (son de terceros, sin su licencia). Reinstálalas con los dos comandos de SPEC §2; `skills-lock.json` fija sus versiones.
4. **GitHub:** repo público https://github.com/Reddo-1/organizador-musica (`gh` en `~/.local/bin`, con sesión de Reddo-1). Se sube solo `main`. La rama local `backup/antes-de-reescribir` guarda el historial de antes de quitar las líneas `Co-Authored-By` y las skills: no la subas nunca.