<?php

use App\Exceptions\AudioNotPlayable;
use App\Models\Song;
use App\Services\AudioPreview;
use App\Services\WaveformPeaks;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->folder = temporaryFolder();
    // The derived files go to a storage of their own, not to the one of the app on this PC.
    app()->useStoragePath(temporaryFolder());
    config(['music.ffmpeg' => is_file((string) env('FFMPEG_BINARY')) ? env('FFMPEG_BINARY') : null]);

    if (! app(AudioPreview::class)->hasFfmpeg()) {
        $this->markTestSkipped('FFMPEG_BINARY no está configurado en este equipo.');
    }
});

function cachedPeaks(): array
{
    return array_map(fn (string $path): string => basename($path), File::glob(storage_path('app/peaks/*')));
}

it('measures the waveform of an MP3 and of an AIFF without touching them', function (string $fixture) {
    $path = putTrack($this->folder, $fixture, $fixture);
    $before = md5_file($path);
    $song = Song::factory()->create(['path' => $path]);

    $waveform = app(WaveformPeaks::class)->peaks($song);

    expect($waveform['duration'])->toBeGreaterThan(0.9)->toBeLessThan(1.2)
        ->and($waveform['peaks'])->toHaveCount(WaveformPeaks::BUCKETS)
        ->and(max($waveform['peaks']))->toBeGreaterThan(0)->toBeLessThanOrEqual(255)
        ->and(min($waveform['peaks']))->toBeGreaterThanOrEqual(0)
        ->and(cachedPeaks())->toBe(["{$song->id}-".filemtime($path).'.json'])
        ->and(md5_file($path))->toBe($before);
})->with(['tagged-v24.mp3', 'tagged.aiff']);

it('reads the stored waveform the second time, even without ffmpeg', function () {
    $song = Song::factory()->create(['path' => putTrack($this->folder, 'a.mp3')]);
    $first = app(WaveformPeaks::class)->peaks($song);

    config(['music.ffmpeg' => null]);

    expect(app(WaveformPeaks::class)->peaks($song))->toEqual($first);
});

it('measures again when the file changes and drops the old waveform', function () {
    $path = putTrack($this->folder, 'a.mp3');
    $song = Song::factory()->create(['path' => $path]);
    app(WaveformPeaks::class)->peaks($song);

    touch($path, filemtime($path) + 60);
    clearstatcache();
    app(WaveformPeaks::class)->peaks($song);

    expect(cachedPeaks())->toBe(["{$song->id}-".filemtime($path).'.json']);
});

it('leaves alone the file another request is writing for the same version', function () {
    $path = putTrack($this->folder, 'a.mp3');
    $song = Song::factory()->create(['path' => $path]);
    $temporary = "{$song->id}-".filemtime($path).'.json.999.part';
    File::ensureDirectoryExists(storage_path('app/peaks'));
    File::put(storage_path("app/peaks/{$temporary}"), 'a medias');

    app(WaveformPeaks::class)->peaks($song);

    expect(cachedPeaks())->toContain($temporary);
});

it('says why there is no waveform', function (string $case, string $reason) {
    $path = putTrack($this->folder, 'a.mp3');

    match ($case) {
        'missing' => File::delete($path),
        'no ffmpeg' => config(['music.ffmpeg' => null]),
        'not audio' => File::put($path, 'esto no es audio'),
    };

    $song = Song::factory()->create(['path' => $path]);

    expect(fn () => app(WaveformPeaks::class)->peaks($song))->toThrow(AudioNotPlayable::class, $reason)
        ->and(cachedPeaks())->toBe([]);
})->with([
    ['missing', 'No se encuentra'],
    ['no ffmpeg', 'ffmpeg'],
    ['not audio', 'a.mp3'],
]);
