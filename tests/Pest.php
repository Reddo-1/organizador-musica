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

/** The Location rekordbox writes for a path: "C:\Música\a b.mp3" → "file://localhost/C:/M%C3%BAsica/a%20b.mp3". */
function rekordboxLocation(string $path): string
{
    $encoded = implode('/', array_map('rawurlencode', explode('/', ltrim(str_replace('\\', '/', $path), '/'))));

    return 'file://localhost/'.preg_replace('/^([A-Za-z])%3A/', '$1:', $encoded);
}

/**
 * An invented collection exported by rekordbox. Each track is its "path" (or a raw "Location"),
 * the attributes of TRACK, and its "cues" as attributes of POSITION_MARK.
 *
 * @param  list<array<string, mixed>>  $tracks
 * @return string The file, in a folder that is deleted after the test.
 */
function rekordboxXml(array $tracks): string
{
    $document = new DOMDocument('1.0', 'UTF-8');
    $root = $document->appendChild($document->createElement('DJ_PLAYLISTS'));
    $root->setAttribute('Version', '1.0.0');
    $collection = $root->appendChild($document->createElement('COLLECTION'));
    $collection->setAttribute('Entries', (string) count($tracks));

    foreach ($tracks as $number => $track) {
        $node = $collection->appendChild($document->createElement('TRACK'));
        $node->setAttribute('TrackID', (string) ($number + 1));
        $node->setAttribute('Location', $track['Location'] ?? rekordboxLocation($track['path']));

        foreach (array_diff_key($track, array_flip(['path', 'Location', 'cues'])) as $name => $value) {
            $node->setAttribute($name, (string) $value);
        }

        foreach ($track['cues'] ?? [] as $cue) {
            $mark = $node->appendChild($document->createElement('POSITION_MARK'));

            foreach ($cue as $name => $value) {
                $mark->setAttribute($name, (string) $value);
            }
        }
    }

    // The playlists only point at tracks of the collection: they are not tracks.
    $playlists = $root->appendChild($document->createElement('PLAYLISTS'));
    $node = $playlists->appendChild($document->createElement('NODE'));
    $node->appendChild($document->createElement('TRACK'))->setAttribute('Key', '1');

    $file = temporaryFolder().DIRECTORY_SEPARATOR.'rekordbox.xml';
    $document->save($file);

    return $file;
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
