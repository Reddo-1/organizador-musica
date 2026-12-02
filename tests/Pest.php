<?php

use Illuminate\Database\Connection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->afterEach(function () {
        removeTemporaryFolders();
        dropScratchDatabases();
    })
    ->in('Feature');

pest()->extend(TestCase::class)
    ->afterEach(fn () => removeTemporaryFolders())
    ->in('Unit');

/** A 1-second audio file generated with ffmpeg (see tests/Fixtures/audio/README.md). */
function audio(string $name): string
{
    return fixture("audio/{$name}");
}

/** An empty folder that plays the music folder; it is deleted after the test. */
function temporaryFolder(): string
{
    $folder = sys_get_temp_dir().DIRECTORY_SEPARATOR.'organizador-tests'.DIRECTORY_SEPARATOR.Str::random(10);
    File::ensureDirectoryExists($folder);
    $GLOBALS['temporaryFolders'][] = $folder;

    return $folder;
}

/** Copies a fixture into the folder as $relative ("JumpUp/Kanine - Sundown.mp3") and returns its path. */
function putTrack(string $folder, string $relative, string $fixture = 'tagged-v24.mp3'): string
{
    $path = $folder.DIRECTORY_SEPARATOR.str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relative);
    File::ensureDirectoryExists(dirname($path));
    File::copy(audio($fixture), $path);

    return $path;
}

function removeTemporaryFolders(): void
{
    foreach ($GLOBALS['temporaryFolders'] ?? [] as $folder) {
        File::deleteDirectory($folder);
    }

    $GLOBALS['temporaryFolders'] = [];
}

/** A connection to the "postgres" database of the server, from where other databases are created and dropped. */
function maintenanceConnection(): Connection
{
    config(['database.connections.maintenance' => [...config('database.connections.pgsql'), 'database' => 'postgres']]);

    return DB::connection('maintenance');
}

/**
 * A new, empty PostgreSQL database, dropped after the test. For what RefreshDatabase cannot do:
 * pg_dump and psql run in the container, in sessions of their own, so they do not see what the test
 * has not committed. Point the app at it with useDatabase().
 */
function scratchDatabase(): string
{
    $name = 'organizador_scratch_'.Str::lower(Str::random(8)).'_test';
    maintenanceConnection()->statement("create database {$name}");
    $GLOBALS['scratchDatabases'][] = $name;

    return $name;
}

/** Makes a database of the server the one the app uses, as if DB_DATABASE said so. */
function useDatabase(string $name): void
{
    config(['database.connections.scratch' => [...config('database.connections.pgsql'), 'database' => $name]]);
    config(['database.default' => 'scratch']);
    DB::purge('scratch');
}

function dropScratchDatabases(): void
{
    if (($GLOBALS['scratchDatabases'] ?? []) === []) {
        return;
    }

    // RefreshDatabase rolls back the default connection when the test ends: give it back its own.
    config(['database.default' => 'pgsql']);
    DB::purge('scratch');

    foreach ($GLOBALS['scratchDatabases'] as $name) {
        maintenanceConnection()->statement("drop database if exists {$name} with (force)");
    }

    DB::purge('maintenance');
    $GLOBALS['scratchDatabases'] = [];
}
