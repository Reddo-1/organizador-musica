# Estado del proyecto

Traspaso para la próxima sesión de Claude Code, escrito el 2026-10-19 y puesto al día el 2026-12-01. CLAUDE.md tiene las reglas y el entorno; aquí va lo que se ha hecho, lo que falta y cómo usar Playwright MCP.

## Primero: abre la sesión en la carpeta del proyecto

El proyecto está en `/home/ricardo/desarrollo/proyectos_varios/organizador-musica`. Antes estaba en `~/proyectos_varios/organizador-musica`, y el 2026-12-01 Playwright MCP se volvió a registrar, en ámbito *local*, en la ruta nueva. Las herramientas de `.playwright-mcp/tools/` ya calculan su ruta y no hay que tocarlas. Si el proyecto se mueve otra vez, hay que repetir el registro de Playwright MCP y reubicar la BD de la demo (ver «Playwright MCP en este proyecto»).

- Si las herramientas `mcp__playwright__browser_*` no están, la sesión no está abierta en esta carpeta. Comprueba con `/mcp`, o con `~/.vscode-server/extensions/anthropic.claude-code-*/resources/native-binary/claude mcp list` desde la carpeta (el `claude` del PATH es el de Windows y mira otra configuración).
- La memoria automática va con la clave de la carpeta del proyecto: la de antes del traslado no se carga aquí. Lo que importa está en este archivo y en CLAUDE.md.
- El usuario es Ricardo: DJ de drum and bass (neuro, deep y techstep) que usa rekordbox en Windows. Escribe en español y trabaja por fases con la spec, comprobando él los «Hecho cuando».

## Qué está hecho

Las fases previa y 0–7 de SPEC.md están terminadas, cada una con su commit; las 8–15 están en «Plan en curso». `php artisan test` da 215 tests y 764 aserciones en verde (eran 777: desde Laravel 13.45, `PendingCommand` ya no cuenta como aserciones las expectativas `expectsOutput…` de los tests de comandos, aunque las sigue comprobando).

| Fase | Commit | Contenido |
|---|---|---|
| Previa | `bbc898f` | Skills de diseño, grill-me y Playwright MCP |
| 0 | `b7242d5` | Panel Filament 5 sin login, tema oscuro y navegación |
| 1 | `d89824c` | Modelo de datos, lectura de etiquetas (getID3), escaneo y exportación .m3u8 |
| 2 | `c0ffc01` | Escanear, Etiquetas y géneros (renombrar y fusionar), Ajustes |
| 3 | `0d61945` | Biblioteca, edición en bloque, reproductor con Range y AIFF vía ffmpeg |
| 4 | `2304443` | Clasificar: cola, ficha, 1–5 para la energía, Ctrl+Enter |
| 5 | `dd48c35` | Generar playlist (página de inicio), presets, setlist ordenable, exportar e historial |
| 6 | `a8b37a9` | Copias diarias y «Copia ahora», `music:import-legacy`, mover la biblioteca |
| Docs | `575ab55` | README.md para instalar en otro PC |
| Usabilidad | ver `git log` | Recorrido completo con Playwright MCP (2026-10-20): arreglos y las mejoras de abajo |
| 7 | ver `git log` | Puesta a punto (2026-12-01): herramientas de Playwright sin ruta escrita, demos reubicadas, versiones menores al día y un test intermitente arreglado |

Sin comprobar, porque en este PC no se puede:
- Que rekordbox importe el `.m3u8` (Fase 5). El archivo sí está verificado: CRLF, UTF-8, orden y rutas de Windows.
- El `musica.db` real de la versión Python (Fase 6). La importación está probada con una base de datos que sigue el esquema de SPEC §5.11. Si la real tiene otras columnas, el comando dice cuál falta.

Las capturas de cada fase están en `.playwright-mcp/capturas/{fase-0,fase-2,…,fase-6,break-ui,usabilidad}/`.

## Plan en curso: Fases 7–15 (2026-12-01)

Están en SPEC.md §8, con su «Hecho cuando». Salen del documento «Plan — App de música (rehacer)», revisado con el usuario en tres rondas de preguntas. En resumen:

| Fase | Contenido | Estado |
|---|---|---|
| 7 | Puesta a punto: Playwright MCP y herramientas en la ruta nueva, versiones menores y modelo | Hecha (2026-12-01) |
| 8 | PostgreSQL en Docker, con sus funciones propias (unaccent, pg_trgm, ICU) | — |
| 9 | Organizar, no montar sets: Biblioteca de inicio, Generar simplificado y «Exportar todas» | — |
| 10 | Pulido visual, sin TailAdmin | — |
| 11 | Reproductor con wavesurfer.js, volumen bajo y autoplay | — |
| 12 | Importar el XML de rekordbox | — |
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
  - capturas en lote con `pw.mjs`, guardadas en disco, abriendo solo las necesarias;
  - `/code-review` en nivel medio;
  - ningún subagente que no haga falta.

## Decisiones que no están en la spec

- **Desarrollo en WSL, no en Windows con Herd.** El PC con la música es otro, Windows con Herd. Todo lo propio de un PC va en `.env` o en Ajustes. README.md explica la instalación allí.
- **Rutas.** La BD guarda rutas de Windows (`C:\…`). `App\Support\LocalPath` es el único sitio que las traduce a `/mnt/c/…` en WSL. Se detecta solo; `MUSIC_WSL` en `.env` lo fuerza.
- **Añadidos para poder llevar la app a otro PC**: `music:relocate-folder {antes} {ahora}` y la sección de Ajustes «Mover la biblioteca» (`LibraryRelocator`). El usuario pidió que la app fuera «escalable/transferible».
- **Inicio.** «Generar playlist» se sirve en `/`. En la Fase 9 pasa a ser Biblioteca.
- **Elegir carpeta.** Un navegador no da la ruta absoluta de una carpeta (`webkitdirectory` solo da rutas relativas), así que el botón de carpeta de los campos de Escanear y Ajustes abre un explorador propio: `FolderBrowser` (servicio) + `App\Livewire\FolderPicker` + el trait `App\Filament\Concerns\PicksFolders`. Lista unidades y carpetas del PC donde corre la app (en WSL, `/mnt/x` se ve como `X:\`), solo nombres de carpetas.
- **Pedido por el usuario el 2026-10-20:** contenido a todo el ancho (`maxContentWidth(Width::Full)`), ▶ en cada fila de Biblioteca con un reproductor fijo abajo (`filament.songs.dock`), formato del archivo (MP3/AIFF…) junto al título en Biblioteca y en la setlist, «Generar» encima de los filtros con su atajo Ctrl+Enter a la vista, «Clasificar los nuevos» tras un escaneo y el número de temas de cada etiqueta enlazado a la Biblioteca filtrada.
- **README** (2026-10-20): pensado para cualquiera que llegue al repo, lo más sencillo posible. Las capturas de `docs/screenshots/` salen de la demo con los artistas cambiados por nombres inventados, para no atribuir temas falsos a artistas reales.
- **Descartado por el usuario (2026-10-20):** Espacio para reproducir y autoplay en Clasificar, y atajos de teclado para el rol. El 2026-12-01 decidió recuperar Espacio y el autoplay, con un interruptor, en la Fase 11. Los atajos para el rol siguen descartados.
- **Organizar, no montar sets (2026-12-01).** El usuario no quiere montar setlists con la app, solo organizar la música (por ejemplo, subgénero neurofunk y percusión 2step). Por eso se descartaron «Siguiente tema» y «Encadenar por key», y en la Fase 9 Generar pierde la curva de energía, el orden y el editor de la setlist.
- **Diseño.** Estilo «true-black flat» (`.taste-skill/direction.json`): fondo #000, tarjetas #111 y paneles anidados #2a2a2a. El violeta queda para las acciones principales. Los colores de energía, roles y categorías están en `app/Support/Palette.php`.

## Playwright MCP en este proyecto

Configuración en `~/.claude.json`, en el proyecto: `"/mnt/c/Program Files/nodejs/node.exe"` con `C:\Program Files\nodejs\node_modules\npm\bin\npx-cli.js @playwright/mcp@latest --output-dir \\wsl.localhost\Ubuntu\home\ricardo\desarrollo\proyectos_varios\organizador-musica\.playwright-mcp`. Para registrarlo de nuevo, desde la carpeta del proyecto: `claude mcp add-json playwright '<json>' --scope local`, con el binario de la extensión de VS Code.

- Abre el Chrome de Windows **con ventana** (sin `--headless`) y con perfil persistente: el usuario lo ve. Si da «browser is already in use», hay otra ventana de Chrome del MCP abierta; ciérrala o llama a `browser_close`.
- Chrome en Windows llega a los servidores de WSL por `http://localhost:PUERTO`, aunque estén escuchando en 127.0.0.1.
- **Nunca uses la instancia del usuario** (`php artisan serve` desde su terminal, puertos 8000 u 8001, con `database/database.sqlite`) para nada que escriba. En una fase anterior un clic de prueba en «Escanear» escribió ajustes y un escaneo en su BD. Usa las instancias de demostración. Arráncalas con Bash y `run_in_background`; cada una tiene su propia BD, música y storage:
  - `.playwright-mcp/tools/serve-demo.sh`: http://localhost:8765, con 40 temas: los audios de `tests/Fixtures/audio` y 30 copias sin etiquetas con nombres «NN - Artista - Título» repartidas en subcarpetas. Para rehacerla: `.playwright-mcp/tools/demo.sh`, y después escanea `.playwright-mcp/demo/music` desde la UI o con `DB_DATABASE=… php artisan music:scan …`. La BD guarda rutas absolutas: si el proyecto cambia de carpeta, sigue con las viejas. Para conservar su clasificación (como se hizo el 2026-12-01), ejecuta `music:relocate-folder {vieja} {nueva} --force` con el `DB_DATABASE` y el `LARAVEL_STORAGE_PATH` de la demo, pon la carpeta nueva en Ajustes y escanea; si no importa, rehazla con `demo.sh`.
  - `.playwright-mcp/tools/serve-worst.sh`: http://localhost:8766, con 500 temas de casos límite. Para rehacerla: `DB_DATABASE=.playwright-mcp/worst.sqlite php artisan migrate:fresh --seeder=WorstCaseLibrarySeeder`.
  - `LARAVEL_STORAGE_PATH` separa el storage de cada instancia. Sin él, las copias diarias y las previews de las demos acaban en el `storage/` del proyecto.
- **Capturas.** No pases `filename` a `browser_take_screenshot`: se resolvería contra una ruta de Windows que no existe. Se guardan solas como `.playwright-mcp/page-<fecha>.png` y también vuelven en la respuesta. Muévelas a `.playwright-mcp/capturas/fase-N/` con un nombre claro.
- **Comprobación de cada fase con UI:** `browser_resize` a 1440×900 y capturas en oscuro y en claro. El tema se cambia con `localStorage.setItem('filament:theme:mode', 'light' | 'dark')` y recargando. Para break-ui, mira también 390 px y que `document.documentElement.scrollWidth` no pase del ancho de la ventana.
- **Selectores útiles:** notificaciones `.fi-no-notification` (filtra por texto), modales `.fi-modal-window`, filas `.fi-ta-row`, setlist `.app-setlist-item`, `.app-setlist-handle` y `.app-setlist-remove`.
- **Arrastrar en la setlist.** Usa SortableJS en modo `forceFallback`, así que el drag de HTML5 (`browser_drag`) no funciona. Hazlo con `browser_run_code_unsafe` y `page.mouse.move` / `down` / `move` / `up` sobre `.app-setlist-handle`. Hay un ejemplo en `.playwright-mcp/tools/steps/f5ab.json`.
- **Alternativa sin MCP en la sesión:** `. ~/.nvm/nvm.sh && node .playwright-mcp/tools/pw.mjs pasos.json carpeta-salida/`. Lanza el mismo servidor MCP sin ventana y aislado, y ejecuta una lista de pasos `{tool, args, save, print, max}`; hay ejemplos en `tools/steps/`. Los scripts de `tools/` calculan la ruta del proyecto desde su propio archivo (`pw.mjs` saca la ruta de Windows de la salida con `wslpath -w`), así que se lanzan desde cualquier carpeta. Cada ejecución es un navegador nuevo, así que el estado de sesión (`#[Session]`, el borrador de Generar) no pasa de una a otra.
- `.playwright-mcp/` está en `.gitignore`: las herramientas, las demos y las capturas solo existen en este PC.

## Entorno de este PC (resumen; el detalle está en CLAUDE.md)

- En cada shell: `export PATH="$HOME/.config/herd-lite/bin:$PATH"; . ~/.nvm/nvm.sh`.
- Tests con salida legible: `env -u CLAUDECODE -u AI_AGENT php artisan test --colors=never`. Dentro de Claude Code, Pest detecta el agente y escribe JSON.
- El `.env` de aquí tiene `FFMPEG_BINARY=/home/ricardo/.local/bin/ffmpeg`. Sin él, el test del AIFF se salta.
- Tras tocar CSS o vistas con clases nuevas: `npm run build`.
- Versiones menores: `composer update` y `npm update --ignore-scripts` (como en `composer setup`); después `npm run build` y los tests. Con la red de GitHub lenta, mira la trampa de `composer update` más abajo.

## Trampas de Filament 5 y Livewire 4 que ya costaron tiempo

- Los datos de `View::make()->viewData()` se cachean con el schema: pasa un closure y, si el registro cambia, `unset($this->cachedSchemas['content'])`.
- Una acción pintada a mano en Blade no comprueba su visibilidad: envuélvela en `@if ($action->isVisible())`.
- `Actions::make()->alignEnd()` usa row-reverse: la primera acción del array queda a la derecha.
- En una página, `$view` choca con la vista de Filament (por eso existe `$queueView` en Clasificar).
- `ToggleButtons` no deja deseleccionar; los `Slider` en dos columnas se solapan, así que van en una y con `markAsRequired(false)`.
- Para testear acciones dentro del schema `content`: `TestAction::make('x')->schemaComponent('clave', schema: 'content')`, y dale `->key('clave')` al `Actions`.
- Los tests que cambian la conexión por defecto tienen que devolverla a `sqlite` antes de terminar, porque RefreshDatabase hace rollback sobre la conexión por defecto (ver `tests/Feature/BackupTest.php`).
- En PHP, el spread `[...$a, 800 => …]` renumera las claves enteras: usa `array_replace`.
- No uses `pkill -f` con un patrón que también aparezca en tu propio comando: mata tu propio shell. Mata por PID.
- `composer update` con la red de GitHub lenta: si la descarga de un paquete agota el tiempo (300 s), Composer pasa a clonar el repositorio entero (`git clone --mirror` de `laravel/framework`) y no acaba. En ese momento `composer.lock` ya está escrito y `vendor/` sigue intacto: para el proceso por PID y ejecuta `composer install`, que descarga lo que falta.
- `#[Session]` guarda el estado de Generar entre visitas: cualquier rango que venga de la sesión o de un preset pasa por `withDefaults()`, que lo ajusta a los límites actuales. Un rango `null` deja el Slider sin tiradores.
- Una rejilla (`display: grid`) con una ruta sin cortes dentro crece hasta su ancho: dale `grid-template-columns: minmax(0, 1fr)`.
- El selector de Filament (`select.js`) se carga en diferido: en una captura justo después de cargar, un Select con valor puede salir vacío.
- `SongFactory` mete un artista al azar en la ruta por defecto, aunque le pases otro `artist`. En un test que busque por nombre de artista o de carpeta, da siempre un `path` explícito: así fallaba 1 de cada 8 veces «it narrows the view by artist, title or path».

## Pendiente

1. **En el PC con la música:** instalar Herd, clonar https://github.com/Reddo-1/organizador-musica, `composer setup`, poner `FFMPEG_BINARY` en `.env` con la ruta a su `ffmpeg.exe`, `php artisan music:import-legacy "C:\…\musica.db"`, Escanear y elegir en Ajustes la carpeta de playlists. Luego comprobar que rekordbox importa un `.m3u8`. Desde la Fase 8 hace falta además Docker Desktop. Más adelante, el usuario traerá:
   - un XML de colección exportado de rekordbox (Fase 12);
   - para la Fase 15: una copia de `musica.db`, el código y el documento de percusión del chat (`claude/patrones-percusion-dnb.md`), una clave de AcoustID, un token de Discogs y Claude Code instalado en ese PC.
2. **Skills en el otro PC:** `.claude/skills/` no está en el repo (son de terceros, sin su licencia). Reinstálalas con los dos comandos de SPEC §2; `skills-lock.json` fija sus versiones.
3. **GitHub:** repo público https://github.com/Reddo-1/organizador-musica (`gh` en `~/.local/bin`, con sesión de Reddo-1). Se sube solo `main`. La rama local `backup/antes-de-reescribir` guarda el historial de antes de quitar las líneas `Co-Authored-By` y las skills: no la subas nunca.
4. **PHP mínimo, por decidir con el usuario.** `composer.lock` exige PHP 8.4.1 o superior (Symfony 8 y Pest 5 lo piden), pero `composer.json` (`^8.3`), el README y SPEC §0 y §2 dicen 8.3. Viene de antes de la Fase 7 y las actualizaciones no lo cambian: `composer why-not php 8.3.0 --locked` da 46 paquetes que lo rechazan con el lock anterior y con el actual, y con 8.4.0 son 18 en los dos (Symfony 8.1 y 8.2 piden `>=8.4.1`). En el PC con la música hará falta PHP 8.4 o superior. Falta decidir si se corrigen `composer.json`, README y spec a 8.4 (lo más simple) o se baja Pest para poder fijar `config.platform.php` en 8.3.
