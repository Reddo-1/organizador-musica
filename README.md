# Organizador de música

Una app para DJs que ordena tu biblioteca de música y te prepara playlists para **rekordbox**.

Le dices dónde está tu música, escuchas cada tema y le pones una energía del 1 al 5, un rol y unas etiquetas. Después eliges, por ejemplo, «neurofunk con energía 3 a 5», y te da la playlist lista para arrastrar a rekordbox. Los filtros que usas a menudo los guardas, y de una vez exportas una playlist por cada uno.

![Generar una playlist](docs/screenshots/generar.png)

**Tus archivos están a salvo.** La app solo los lee: nunca los modifica, mueve, renombra ni borra, ni cambia sus etiquetas. Tampoco toca rekordbox.

## Cómo se usa

1. **Escanear.** Elige tu carpeta de música y pulsa *Escanear carpeta*. La app da de alta todos los temas.
2. **Clasificar.** Va tema a tema. Escuchas, pulsas una tecla del **1** al **5** para la energía y **Ctrl+Enter** para pasar al siguiente. También puedes ponerle rol (abrir, cuerpo, peso, respiro), subgénero, percusión, año, BPM, key y notas.
3. **Biblioteca.** Es la página de inicio: todos tus temas en una tabla. Puedes buscar, filtrar, escuchar con ▶ y cambiar muchos temas a la vez.
4. **Generar playlist.** Elige los filtros y verás al instante los temas que cumplen, por artista y título. Pulsa *Guardar .m3u8* (o *Descargar .m3u8*) para llevarte todos. Si guardas los filtros como *preset*, *Exportar todas* escribe un `.m3u8` por cada uno en tu carpeta de playlists, sustituyendo los anteriores y sin borrar nada más.
5. **En rekordbox**, arrastra el archivo `.m3u8` a *Playlists* (o *Archivo → Importar → Importar playlist*).

**¿Quieres ver aquí lo que ya tienes en rekordbox?** En rekordbox, *Archivo → Exportar colección en formato xml*; en la app, **Ajustes → rekordbox**, elige ese archivo y pulsa *Importar ahora*. Trae BPM, key, cues, sello, comentario, color y fecha de alta, sin tocar lo que hayas corregido a mano.

![Clasificar un tema](docs/screenshots/clasificar.png)

![La biblioteca](docs/screenshots/biblioteca.png)

## Instalarla en Windows

Funciona en tu propio PC, en el navegador, sin cuenta. Solo necesita internet para instalarse.

**¿Ya tenías una versión anterior en el PC?** Antes de empezar, borra todos sus restos: mira [Si ya tenías una versión anterior](#si-ya-tenías-una-versión-anterior).

1. Instala **[Laravel Herd](https://herd.laravel.com)** (es gratis). Trae PHP, Composer y Node, que es lo que la app necesita.
2. Instala **[Docker Desktop](https://www.docker.com/products/docker-desktop/)** (también gratis) y ábrelo. La base de datos, PostgreSQL, corre en un contenedor suyo.
3. Descarga este proyecto dentro de la carpeta `Herd` de tu usuario (`C:\Users\TU_USUARIO\Herd`). Puedes hacerlo con *Code → Download ZIP* en esta página y descomprimirlo ahí, o con:
   ```
   git clone https://github.com/Reddo-1/organizador-musica
   ```
4. Abre una terminal en la carpeta `organizador-musica` y escribe:
   ```
   composer setup
   ```
   Tarda un par de minutos la primera vez: también descarga y arranca la base de datos.
5. Abre **http://organizador-musica.test** en el navegador.
6. Ve a **Escanear**, pulsa el botón de la carpeta para elegir dónde está tu música y pulsa *Escanear carpeta*.

**Docker Desktop tiene que estar abierto** cada vez que uses la app. La base de datos se arranca sola con él y se guarda en un volumen de Docker, así que no pierdes nada al cerrarlo ni al reiniciar el PC.

**Para escuchar archivos AIFF** en la app hace falta [ffmpeg](https://www.gyan.dev/ffmpeg/builds/). Descárgalo y pon la ruta de `ffmpeg.exe` en el archivo `.env` del proyecto, por ejemplo:
```
FFMPEG_BINARY='C:\ffmpeg\bin\ffmpeg.exe'
```
El resto de formatos (MP3, WAV, FLAC, M4A, OGG) se escuchan sin nada más.

¿Sin Herd? Vale cualquier PHP 8.4 o superior con Composer y Node (y Docker): `composer setup` y después `php artisan serve`, y se abre en http://localhost:8000.

## Si ya tenías una versión anterior

Las primeras versiones de esta app guardaban los datos en un archivo SQLite; la actual usa PostgreSQL en Docker. Si en el PC quedan restos de una versión anterior, **bórralos todos antes de instalar**, para que no se mezclen con los de ahora:

- **De una versión anterior de esta app**, en su carpeta: `database\database.sqlite` (y `database.sqlite-wal` y `database.sqlite-shm`, si están), los archivos `.sqlite` de `storage\app\backups` y el archivo `.env`. `composer setup` crea un `.env` nuevo, pero solo si no hay uno: con el viejo, que apunta a SQLite, falla al preparar la base de datos. Vuelve a poner en el nuevo lo que fuera tuyo (por ejemplo, `FFMPEG_BINARY`).
- **De la versión en Python**: lo que quede de ella, con su `musica.db`. Antes, importa ese `musica.db` (mira «Traer tu biblioteca de otro sitio») y comprueba que están todos los temas.

Lo que clasificaste en la versión con SQLite no pasa a la actual: vuelves a empezar con *Escanear*. Tu música y los `.m3u8` que ya exportaste no se tocan.

## Copias de seguridad

Cada día, la primera vez que abres la app, se guarda una copia de tus clasificaciones en la carpeta `storage\app\backups` del proyecto (archivos `music_AAAA-MM-DD.sql`). Se guardan las 10 últimas. En **Ajustes** ves dónde están y puedes hacer una al momento con *Copia ahora*.

Para recuperar una copia, con Docker abierto:
```
php artisan music:restore "storage\app\backups\music_2026-12-02.sql"
```
Te pregunta antes, porque **sustituye todo lo que hay ahora** en la base de datos por lo de la copia.

## Traer tu biblioteca de otro sitio

- **De otro PC con esta app:** instala la app como arriba, copia allí la copia de seguridad más reciente del PC de antes (la de `storage\app\backups`) y restáurala con `php artisan music:restore "C:\ruta\a\music_AAAA-MM-DD.sql"`. Si la copia es de una versión anterior de la app, ejecuta después `php artisan migrate`.
- **Si moviste la música a otra carpeta o a otro disco:** en **Ajustes → Mover la biblioteca** cambias la carpeta de todos los temas de una vez, sin perder lo clasificado. Después, *Escanear*.
- **De la versión anterior en Python:** `php artisan music:import-legacy "C:\ruta\a\musica.db"`. Trae los temas con su clasificación. Se puede repetir sin duplicar nada.

## Para desarrolladores

Laravel 13, Filament 5 y PostgreSQL 18 en Docker (`compose.yaml`), sin usuarios ni login. La especificación completa está en [SPEC.md](SPEC.md), y las notas de desarrollo en [CLAUDE.md](CLAUDE.md) y [ESTADO.md](ESTADO.md).

| Comando | Qué hace |
|---|---|
| `composer setup` | Deja la app lista en un PC nuevo, con su base de datos |
| `docker compose up -d --wait` | Arranca la base de datos (y la de los tests, `organizador_test`) |
| `php artisan test` | Pasa los tests, sobre PostgreSQL |
| `npm run build` | Recompila el tema tras tocar CSS o vistas |
| `php artisan music:scan` | Escanea la carpeta de música, como el botón *Escanear* |
| `php artisan music:import-rekordbox {coleccion.xml}` | Trae los datos de rekordbox, como el botón *Importar ahora* |
| `php artisan music:relocate-folder {antes} {ahora}` | Cambia la carpeta de todos los temas |
| `php artisan music:restore {copia.sql}` | Sustituye la base de datos por una copia de seguridad |

Lo que cambia de un PC a otro va en `.env` (`APP_URL`, `MUSIC_FOLDER`, `MUSIC_PLAYLISTS_FOLDER`, `FFMPEG_BINARY`, `DOCKER_BINARY`) o en **Ajustes**, nunca en el código. En `.env`, escribe las rutas de Windows entre comillas simples.

La base de datos escucha en el puerto 5433 (`DB_PORT`), para no chocar con un PostgreSQL que ya tengas en el 5432. Los datos viven en el volumen `db-data`: `docker compose down` los conserva y `docker compose down -v` los borra. Las copias de seguridad se hacen con `pg_dump` dentro del contenedor (`DB_CONTAINER`, `organizador-db`), así que no hace falta instalar nada más. Si dicen que no encuentran «docker», pon en `DOCKER_BINARY` la ruta completa de `docker.exe`.

También corre en WSL: la base de datos guarda rutas de Windows (`C:\...`) y la app las traduce a `/mnt/c/...` al leer el disco. Sin la integración de Docker Desktop con WSL no existe `docker`, solo `docker.exe`: pon `DOCKER_BINARY=docker.exe` en `.env` y usa `docker.exe compose up -d --wait` en lugar de `composer setup` para la base de datos.

## Licencia

[MIT](LICENSE).
