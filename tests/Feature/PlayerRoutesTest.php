<?php

use App\Models\Song;
use App\Services\AudioPreview;
use Illuminate\Support\Facades\Exceptions;

beforeEach(function () {
    $this->folder = temporaryFolder();
    app()->useStoragePath(temporaryFolder());
    config(['music.ffmpeg' => is_file((string) env('FFMPEG_BINARY')) ? env('FFMPEG_BINARY') : null]);
});

it('serves the waveform as JSON', function () {
    if (! app(AudioPreview::class)->hasFfmpeg()) {
        $this->markTestSkipped('FFMPEG_BINARY no está configurado en este equipo.');
    }

    $song = Song::factory()->create(['path' => putTrack($this->folder, 'a.mp3')]);

    $this->get("/songs/{$song->id}/peaks")
        ->assertOk()
        ->assertJsonCount(1000, 'peaks')
        ->assertJsonStructure(['duration', 'peaks']);
});

it('answers empty when the waveform cannot be measured, and notes why', function () {
    Exceptions::fake();
    config(['music.ffmpeg' => null]);
    $song = Song::factory()->create(['path' => putTrack($this->folder, 'a.mp3')]);

    $this->get("/songs/{$song->id}/peaks")->assertNoContent();

    Exceptions::assertReportedCount(1);
});

it('serves the cover art, or nothing when there is none', function () {
    $with = Song::factory()->create(['path' => putTrack($this->folder, 'con.mp3', 'cover.mp3')]);
    $without = Song::factory()->create(['path' => putTrack($this->folder, 'sin.mp3')]);

    $this->get("/songs/{$with->id}/cover")->assertOk()->assertHeader('Content-Type', 'image/png');
    $this->get("/songs/{$without->id}/cover")->assertNoContent();
});

it('answers 404 for a song or a file that is not there', function (string $what) {
    $song = Song::factory()->create(['path' => $this->folder.'/no-esta.mp3']);

    $this->get("/songs/{$song->id}/{$what}")->assertNotFound();
    $this->get("/songs/999999/{$what}")->assertNotFound();
})->with(['peaks', 'cover']);
