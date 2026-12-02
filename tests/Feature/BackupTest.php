<?php

use App\Http\Middleware\BackupDaily;
use App\Models\Genre;
use App\Models\Song;
use App\Services\BackupManager;
use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Process;
use Symfony\Component\Process\Exception\ProcessTimedOutException as SymfonyTimeout;
use Symfony\Component\Process\Exception\RuntimeException as ProcessLaunchException;
use Symfony\Component\Process\Process as SymfonyProcess;

beforeEach(function () {
    // A storage folder of its own, so the copies never land in the real one.
    $this->storage = temporaryFolder();
    $this->app->useStoragePath($this->storage);
    $this->folder = $this->storage.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'backups';
    $this->dockerIsClosed = ['*' => Process::result(errorOutput: 'Cannot connect to the Docker daemon', exitCode: 1)];
});

/** What BackupManager sends to the container to make a copy of the app's database. */
function pgDumpCommand(): array
{
    return [
        config('music.docker_binary'), 'exec', config('music.db_container'),
        'pg_dump', '--username='.config('database.connections.pgsql.username'), '--dbname='.config('database.connections.pgsql.database'),
        '--clean', '--if-exists', '--no-owner', '--no-privileges',
    ];
}

/** What it sends to load a copy into a database. */
function psqlCommand(string $database): array
{
    return [
        config('music.docker_binary'), 'exec', '-i', config('music.db_container'),
        'psql', '--username='.config('database.connections.pgsql.username'), "--dbname={$database}",
        '--single-transaction', '--quiet', '--set=ON_ERROR_STOP=1',
    ];
}

it('makes one copy a day with pg_dump inside the container and keeps it', function () {
    Process::fake(['*' => Process::result(output: "-- copia de hoy\n")]);
    $this->travelTo('2026-10-19 09:00');
    $backups = app(BackupManager::class);

    $file = $backups->dailyBackup();

    expect($file)->toBe($this->folder.DIRECTORY_SEPARATOR.'music_2026-10-19.sql')
        ->and(file_get_contents($file))->toBe("-- copia de hoy\n")
        // Written under another name and renamed: nothing else is left in the folder.
        ->and(array_map('basename', glob($this->folder.DIRECTORY_SEPARATOR.'*')))->toBe(['music_2026-10-19.sql']);
    Process::assertRan(pgDumpCommand());

    $this->travelTo('2026-10-19 23:00');

    expect($backups->dailyBackup())->toBe($file);
    Process::assertRanTimes(fn () => true, 1);
});

it('copies on the first request of the day', function () {
    Process::fake(['*' => Process::result(output: '-- copia')]);
    $this->travelTo('2026-10-20 08:00');

    app(BackupDaily::class)->handle(request(), fn () => response('ok'));

    expect(file_exists($this->folder.DIRECTORY_SEPARATOR.'music_2026-10-20.sql'))->toBeTrue();
});

it('makes a copy on request and keeps only the newest ones', function () {
    Process::fake(['*' => Process::result(output: '-- copia')]);
    config(['music.backups_to_keep' => 3]);
    $backups = app(BackupManager::class);

    foreach (range(1, 5) as $minute) {
        $this->travelTo("2026-10-19 10:0{$minute}:00");
        $file = $backups->backupNow();
        touch($file, now()->getTimestamp());
    }

    expect(collect($backups->backups())->pluck('name')->all())->toBe([
        'music_2026-10-19_100500.sql',
        'music_2026-10-19_100400.sql',
        'music_2026-10-19_100300.sql',
    ]);
});

it('does not try again for an hour when the daily copy fails', function () {
    Process::fake($this->dockerIsClosed);
    $backups = app(BackupManager::class);

    expect(fn () => $backups->dailyBackup())->toThrow(RuntimeException::class, 'No se pudo hacer la copia: Cannot connect to the Docker daemon');
    expect($backups->dailyBackup())->toBeNull()
        ->and($backups->backups())->toBe([]);
    Process::assertRanTimes(fn () => true, 1);

    $this->travel(61)->minutes();

    expect(fn () => $backups->dailyBackup())->toThrow(RuntimeException::class);
    Process::assertRanTimes(fn () => true, 2);
});

it('keeps the app opening when the daily copy fails', function () {
    Exceptions::fake();
    Process::fake($this->dockerIsClosed);

    $response = app(BackupDaily::class)->handle(request(), fn () => response('ok'));

    expect($response->getContent())->toBe('ok');
    Exceptions::assertReported(RuntimeException::class);
});

it('says so when Docker is not found', function () {
    Process::fake(['*' => fn () => throw new ProcessLaunchException('Unable to launch a new process.')]);

    expect(fn () => app(BackupManager::class)->backupNow())
        ->toThrow(RuntimeException::class, 'No se pudo hacer la copia: no se pudo ejecutar «'.config('music.docker_binary').'»');
});

it('says so when a copy takes too long', function () {
    Process::fake(['*' => function () {
        throw new ProcessTimedOutException(new SymfonyTimeout(new SymfonyProcess(['docker']), SymfonyTimeout::TYPE_GENERAL), Process::result());
    }]);

    expect(fn () => app(BackupManager::class)->backupNow())->toThrow(RuntimeException::class, 'tardó más de 300 segundos');
});

it('gives the exit code when the command says nothing', function () {
    Process::fake(['*' => Process::result(exitCode: 127)]);

    expect(fn () => app(BackupManager::class)->backupNow())->toThrow(RuntimeException::class, 'el proceso terminó con el código 127');
});

it('feeds a copy to psql inside the container, into the app database or the one named', function () {
    Process::fake();
    $file = $this->storage.DIRECTORY_SEPARATOR.'copia.sql';
    file_put_contents($file, '-- copia');

    app(BackupManager::class)->restore($file);
    app(BackupManager::class)->restore($file, 'otra_base');

    Process::assertRanTimes(fn () => true, 2);
    Process::assertRan(psqlCommand(config('database.connections.pgsql.database')));
    Process::assertRan(psqlCommand('otra_base'));
});

it('refuses to restore a file that does not exist', function () {
    Process::fake();

    expect(fn () => app(BackupManager::class)->restore($this->storage.DIRECTORY_SEPARATOR.'no-existe.sql'))
        ->toThrow(RuntimeException::class, 'No existe el archivo');
    Process::assertNothingRan();
});

it('says what psql said when a copy cannot be restored', function () {
    Process::fake(['*' => Process::result(errorOutput: 'FATAL:  database "otra" does not exist', exitCode: 2)]);
    $file = $this->storage.DIRECTORY_SEPARATOR.'copia.sql';
    file_put_contents($file, '-- copia');

    expect(fn () => app(BackupManager::class)->restore($file, 'otra'))
        ->toThrow(RuntimeException::class, 'No se pudo restaurar la copia: FATAL:  database "otra" does not exist');
});

// From here on, with the real PostgreSQL of compose.yaml: the copies are made in databases of their own.

it('restores a copy of «Copia ahora» into an empty database', function () {
    useDatabase(scratchDatabase());
    Artisan::call('migrate', ['--force' => true]);
    Genre::findOrCreateNamed('Neurofunk');
    Song::factory()->create(['title' => 'Sombra']);

    $file = app(BackupManager::class)->backupNow();

    $empty = scratchDatabase();
    app(BackupManager::class)->restore($file, $empty);
    useDatabase($empty);

    expect(Song::query()->pluck('title')->all())->toBe(['Sombra'])
        // The collation of the names travels with the copy.
        ->and(Genre::query()->where('name', 'neurofunk')->exists())->toBeTrue();
});

it('puts back what a copy had over the database it came from', function () {
    useDatabase(scratchDatabase());
    Artisan::call('migrate', ['--force' => true]);
    Song::factory()->create(['title' => 'Sombra']);
    $file = app(BackupManager::class)->backupNow();
    Song::query()->delete();
    Song::factory()->create(['title' => 'Otro tema']);

    app(BackupManager::class)->restore($file);

    expect(Song::query()->pluck('title')->all())->toBe(['Sombra']);
});

it('leaves the database as it was when a copy fails halfway', function () {
    useDatabase(scratchDatabase());
    Artisan::call('migrate', ['--force' => true]);
    Song::factory()->create(['title' => 'Sombra']);
    $broken = $this->storage.DIRECTORY_SEPARATOR.'rota.sql';
    file_put_contents($broken, "drop table songs cascade;\nselect * from no_existe;\n");

    expect(fn () => app(BackupManager::class)->restore($broken))
        ->toThrow(RuntimeException::class, 'no_existe');

    expect(Song::query()->pluck('title')->all())->toBe(['Sombra']);
});
