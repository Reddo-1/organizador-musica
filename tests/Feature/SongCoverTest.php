<?php

use App\Models\Song;
use App\Services\SongCover;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->folder = temporaryFolder();
    app()->useStoragePath(temporaryFolder());
});

function cachedCovers(): array
{
    return array_map(fn (string $path): string => basename($path), File::glob(storage_path('app/covers/*')));
}

it('copies the cover art of an MP3, an AIFF and an M4A without touching them', function (string $fixture) {
    $path = putTrack($this->folder, $fixture, $fixture);
    $before = md5_file($path);
    $song = Song::factory()->create(['path' => $path]);

    $cover = app(SongCover::class)->find($song);

    expect($cover['mime'])->toBe('image/png')
        ->and(getimagesize($cover['path'])[0])->toBe(16)
        ->and(cachedCovers())->toBe(["{$song->id}-".filemtime($path).'.png'])
        ->and(app(SongCover::class)->find($song))->toBe($cover)
        ->and(md5_file($path))->toBe($before);
})->with(['cover.mp3', 'cover.aiff', 'cover.m4a']);

it('remembers that a song has no cover', function () {
    $path = putTrack($this->folder, 'a.mp3');
    $song = Song::factory()->create(['path' => $path]);

    expect(app(SongCover::class)->find($song))->toBeNull()
        ->and(cachedCovers())->toBe(["{$song->id}-".filemtime($path).'.none'])
        ->and(app(SongCover::class)->find($song))->toBeNull();
});

it('reads the tags again when the file changes', function () {
    $path = putTrack($this->folder, 'a.mp3');
    $song = Song::factory()->create(['path' => $path]);
    app(SongCover::class)->find($song);

    File::copy(audio('cover.mp3'), $path);
    touch($path, filemtime($path) + 60);
    clearstatcache();

    expect(app(SongCover::class)->find($song)['mime'])->toBe('image/png')
        ->and(cachedCovers())->toBe(["{$song->id}-".filemtime($path).'.png']);
});

it('has no cover for a missing file', function () {
    $song = Song::factory()->create(['path' => $this->folder.'/no-esta.mp3']);

    expect(app(SongCover::class)->find($song))->toBeNull()
        ->and(cachedCovers())->toBe([]);
});
