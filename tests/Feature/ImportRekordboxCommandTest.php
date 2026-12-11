<?php

use App\Models\Song;
use App\Services\Settings;

beforeEach(function () {
    $this->song = Song::factory()->create(['path' => 'C:\Music\Zorvak - Uno.mp3', 'bpm' => 170, 'bpm_source' => 'tags']);
    $this->file = rekordboxXml([
        ['path' => 'C:\Music\Zorvak - Uno.mp3', 'AverageBpm' => '174.00'],
        ['path' => 'C:\Music\No está.mp3'],
    ]);
});

it('imports the XML given to it and says what it did', function () {
    $this->artisan('music:import-rekordbox', ['path' => $this->file])
        ->expectsOutputToContain('Temas emparejados')
        ->expectsOutputToContain('C:\Music\No está.mp3')
        ->assertSuccessful();

    expect($this->song->fresh()->bpm)->toBe(174.0);
});

it('uses the XML of Ajustes without a path', function () {
    app(Settings::class)->setRekordboxXml($this->file);

    $this->artisan('music:import-rekordbox')->assertSuccessful();

    expect($this->song->fresh()->bpm)->toBe(174.0);
});

it('fails saying why', function () {
    $this->artisan('music:import-rekordbox', ['path' => '/no/existe.xml'])
        ->expectsOutputToContain('No se encuentra el XML')
        ->assertFailed();
});
