<?php

namespace App\Services;

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use RuntimeException;
use Symfony\Component\Process\Exception\RuntimeException as ProcessLaunchException;

/**
 * Copies of the database (SPEC §5.10): one a day on the first request of the day, and one whenever
 * the user asks, kept in storage/app/backups. They are plain SQL made by pg_dump inside the
 * PostgreSQL container of compose.yaml, and restore() loads one back with psql. Only the newest
 * few are kept.
 */
final class BackupManager
{
    public function directory(): string
    {
        return storage_path('app/backups');
    }

    /** Today's copy, made now if it does not exist yet; null if a try less than an hour ago failed. */
    public function dailyBackup(): ?string
    {
        $file = $this->pathFor(now()->format('Y-m-d'));

        if (is_file($file)) {
            return $file;
        }

        // While the copy keeps failing (docker not found, wrong DB_CONTAINER) every request would start a process that fails: one try an hour.
        if (! Cache::add('backups.daily-attempt', true, now()->addHour())) {
            return null;
        }

        $this->dumpTo($file);

        return $file;
    }

    /** "Copia ahora": a copy named with the time, so it never clashes with today's. */
    public function backupNow(): string
    {
        $file = $this->pathFor(now()->format('Y-m-d_His'));
        $this->dumpTo($file);

        return $file;
    }

    /** @return list<array{path: string, name: string, size: int, time: int}> Newest first. */
    public function backups(): array
    {
        return collect(File::glob($this->pathFor('*')))
            ->map(fn (string $path): array => [
                'path' => $path,
                'name' => basename($path),
                'size' => (int) filesize($path),
                'time' => (int) filemtime($path),
            ])
            ->sortByDesc(fn (array $backup): string => $backup['time'].$backup['name'])
            ->values()
            ->all();
    }

    /**
     * Replaces everything in a database with the copy: the app's own, or the named one, which has
     * to exist and can be empty. All or nothing: if the file fails anywhere, the database stays as it was.
     */
    public function restore(string $file, ?string $database = null): void
    {
        if (! is_file($file)) {
            throw new RuntimeException("No existe el archivo {$file}.");
        }

        $config = DB::connection()->getConfig();
        $handle = fopen($file, 'rb');

        try {
            $this->run('No se pudo restaurar la copia', [
                'psql', '--username='.$config['username'], '--dbname='.($database ?? $config['database']),
                '--single-transaction', '--quiet', '--set=ON_ERROR_STOP=1',
            ], input: $handle, timeout: 900);
        } finally {
            fclose($handle);
        }
    }

    private function dumpTo(string $file): void
    {
        $config = DB::connection()->getConfig();

        $result = $this->run('No se pudo hacer la copia', [
            'pg_dump', '--username='.$config['username'], '--dbname='.$config['database'],
            // So a copy loads over a database that already has tables, and under another user.
            '--clean', '--if-exists', '--no-owner', '--no-privileges',
        ]);

        File::ensureDirectoryExists($this->directory());

        // Written under another name and renamed, so a copy cut short never passes for the day's.
        $partial = $file.'.part';

        try {
            File::put($partial, $result->output());
            File::move($partial, $file);
        } finally {
            File::delete($partial);
        }

        $this->prune();
    }

    /**
     * Runs a command inside the database container, and turns anything that goes wrong (Docker
     * closed or not found, a timeout, an error of the command itself) into a RuntimeException
     * whose message is fit for the user.
     *
     * @param  list<string>  $command
     * @param  resource|null  $input  What the command reads from its standard input.
     */
    private function run(string $failure, array $command, mixed $input = null, int $timeout = 300): ProcessResult
    {
        $docker = config('music.docker_binary');

        try {
            $result = Process::timeout($timeout)->input($input)->run([
                $docker, 'exec', ...($input === null ? [] : ['-i']), config('music.db_container'), ...$command,
            ]);
        } catch (ProcessTimedOutException) {
            throw new RuntimeException("{$failure}: tardó más de {$timeout} segundos.");
        } catch (ProcessLaunchException) {
            // On Windows a missing docker.exe is an exception, not an exit code.
            throw new RuntimeException("{$failure}: no se pudo ejecutar «{$docker}». Instala Docker o pon la ruta completa en DOCKER_BINARY, en .env.");
        }

        if ($result->failed()) {
            throw new RuntimeException($failure.': '.str(trim($result->errorOutput()) ?: 'el proceso terminó con el código '.$result->exitCode())->limit(400));
        }

        return $result;
    }

    private function pathFor(string $stamp): string
    {
        return $this->directory().DIRECTORY_SEPARATOR."music_{$stamp}.sql";
    }

    private function prune(): void
    {
        foreach (array_slice($this->backups(), (int) config('music.backups_to_keep')) as $old) {
            File::delete($old['path']);
        }
    }
}
