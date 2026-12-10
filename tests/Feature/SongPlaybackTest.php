<?php

use App\Models\Song;
use App\Services\AudioPreview;
use App\Services\SongPlayback;

beforeEach(function () {
    $this->folder = temporaryFolder();
    config(['music.ffmpeg' => null]);
});

it('jumps 16 bars, or 10 seconds without a BPM', function (?float $bpm, float $seconds) {
    expect(SongPlayback::skipSeconds($bpm))->toBe($seconds);
})->with([
    [174.0, 22.07],
    [87.0, 44.14],
    [null, 10.0],
    [0.0, 10.0],
]);

it('gives the player the addresses of a song', function () {
    $path = putTrack($this->folder, 'a.mp3');
    $song = Song::factory()->create(['path' => $path, 'artist' => 'Kanine', 'title' => 'Sombra', 'bpm' => 174, 'duration' => 372.5]);
    $version = filemtime($path);

    expect(app(SongPlayback::class)->for($song))->toBe([
        'id' => $song->id,
        'label' => 'Kanine - Sombra',
        'status' => AudioPreview::NATIVE,
        'src' => url("/songs/{$song->id}/audio"),
        // Without ffmpeg there is nothing to retry with.
        'retry' => null,
        'peaks' => url("/songs/{$song->id}/peaks?v={$version}"),
        'cover' => url("/songs/{$song->id}/cover?v={$version}"),
        'duration' => 372.5,
        'skip' => 22.07,
    ]);
});

it('has no waveform or cover to ask for when the file is missing', function () {
    $song = Song::factory()->create(['path' => $this->folder.'/no-esta.mp3']);

    expect(app(SongPlayback::class)->for($song))
        ->toMatchArray(['status' => AudioPreview::MISSING, 'peaks' => null, 'cover' => null]);
});
