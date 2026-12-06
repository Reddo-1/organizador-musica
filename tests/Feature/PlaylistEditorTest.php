<?php

use App\Models\Playlist;
use App\Models\Song;
use App\Services\PlaylistEditor;
use App\Services\Settings;

beforeEach(function () {
    $this->editor = app(PlaylistEditor::class);
    $this->playlist = Playlist::factory()->create(['name' => 'Set de prueba']);
    $this->songs = collect([[3, 300], [5, 245.4], [null, null], [2, 200]])
        ->map(fn (array $s) => Song::factory()->create(['energy' => $s[0], 'duration' => $s[1]]));
    $this->playlist->songs()->attach($this->songs->mapWithKeys(fn (Song $song, int $i) => [$song->id => ['position' => $i + 1]])->all());
});

it('adds up the duration and counts songs without one', function () {
    expect($this->editor->duration($this->playlist))->toBe(['seconds' => 745.4, 'unknown' => 1]);
});

it('exports the playlist in order to the playlists folder', function () {
    $folder = temporaryFolder();
    app(Settings::class)->setPlaylistsFolder($folder);

    $path = $this->editor->export($this->playlist);

    expect($path)->toEndWith('Set de prueba.m3u8')
        ->and(file_get_contents($path))->toStartWith("#EXTM3U\r\n#EXTINF:300,")
        ->and(substr_count(file_get_contents($path), '#EXTINF'))->toBe(4);
});

it('renders the same file to download', function () {
    $folder = temporaryFolder();
    app(Settings::class)->setPlaylistsFolder($folder);

    expect($this->editor->m3u8($this->playlist))->toBe(file_get_contents($this->editor->export($this->playlist)));
});
