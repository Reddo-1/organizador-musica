<?php

use App\Data\RekordboxTrack;
use App\Enums\RekordboxColor;
use App\Services\RekordboxXml;

/** @return list<RekordboxTrack> */
function readTracks(string $file): array
{
    return iterator_to_array(app(RekordboxXml::class)->tracks($file), false);
}

it('reads what the app imports of each track of the collection', function () {
    $file = rekordboxXml([[
        'path' => 'C:\Música\DNB\Neuro & Deep\Zorvak - Señal #1.mp3',
        'AverageBpm' => '174.004', 'Tonality' => 'Am', 'Label' => 'Sello Uno', 'Comments' => ' Para abrir ',
        'DateAdded' => '2021-03-14', 'Colour' => '0xFF007F',
        'cues' => [
            ['Name' => 'Vuelta', 'Type' => '4', 'Start' => '90.5', 'End' => '95.25', 'Num' => '-1'],
            ['Name' => 'Drop', 'Type' => '0', 'Start' => '45.123', 'Num' => '0', 'Red' => '40', 'Green' => '226', 'Blue' => '20'],
        ],
    ]]);

    [$track] = readTracks($file);

    expect($track->path)->toBe('C:\Música\DNB\Neuro & Deep\Zorvak - Señal #1.mp3')
        ->and($track->bpm)->toBe(174.0)
        ->and($track->musicalKey)->toBe('8A')
        ->and($track->label)->toBe('Sello Uno')
        ->and($track->comment)->toBe('Para abrir')
        ->and($track->addedOn)->toBe('2021-03-14')
        ->and($track->color)->toBe(RekordboxColor::Pink)
        ->and($track->cues)->toHaveCount(2)
        ->and(get_object_vars($track->cues[0]))->toBe(['hotCue' => 0, 'type' => 'cue', 'name' => 'Drop', 'start' => 45.123, 'end' => null, 'color' => '#28E214'])
        ->and(get_object_vars($track->cues[1]))->toBe(['hotCue' => null, 'type' => 'loop', 'name' => 'Vuelta', 'start' => 90.5, 'end' => 95.25, 'color' => null]);
});

it('gives nothing for what rekordbox has not analysed or filled in', function () {
    [$track] = readTracks(rekordboxXml([[
        'path' => 'C:\a.mp3', 'AverageBpm' => '0.00', 'Tonality' => '', 'DateAdded' => 'ayer', 'Colour' => '',
    ]]));

    expect([$track->bpm, $track->musicalKey, $track->label, $track->comment, $track->addedOn, $track->color, $track->cues])
        ->toBe([null, null, null, null, null, null, []]);
});

it('cuts a key it does not know to what the song card takes', function () {
    $file = rekordboxXml([['path' => 'C:\a.mp3', 'Tonality' => 'A minor / 8A (Mixed In Key)']]);

    expect(iterator_to_array(app(RekordboxXml::class)->tracks($file))[0]->musicalKey)->toBe('A minor / 8A (Mixed ');
});

it('takes the closest of the eight colours for another value', function () {
    expect(RekordboxColor::fromXml('0xF00510'))->toBe(RekordboxColor::Red)
        ->and(RekordboxColor::fromXml('0x25FDE9'))->toBe(RekordboxColor::Aqua)
        ->and(RekordboxColor::fromXml('verde'))->toBeNull();
});

it('turns a Location into the path as the library stores it', function (string $location, ?string $path) {
    expect(RekordboxXml::path($location))->toBe($path);
})->with([
    'a Windows drive' => ['file://localhost/c:/Music/Un%20tema%20%5B2%5D.mp3', 'C:\Music\Un tema [2].mp3'],
    // "n" followed by a combining tilde, as macOS writes it, is composed into one character.
    'decomposed accents' => ['file://localhost/C:/Sen%CC%83al.mp3', "C:\\Se\u{00F1}al.mp3"],
    'a Mac' => ['file://localhost/Users/dj/Music/a.mp3', '/Users/dj/Music/a.mp3'],
    'a network share' => ['file://localhost//nas/music/a.mp3', '\\\\nas\music\a.mp3'],
    'something else' => ['rekordbox:tidal:123', null],
]);

it('skips a track that is not a file', function () {
    $file = rekordboxXml([['Location' => 'soundcloud:tracks:1'], ['path' => 'C:\a.mp3']]);

    expect(readTracks($file))->toHaveCount(1);
});

it('reads an empty collection', function () {
    expect(readTracks(rekordboxXml([])))->toBe([]);
});

it('says why a file cannot be read', function (?string $contents, string $message) {
    $file = temporaryFolder().DIRECTORY_SEPARATOR.'x.xml';

    if ($contents !== null) {
        file_put_contents($file, $contents);
    }

    expect(fn () => readTracks($file))->toThrow(RuntimeException::class, $message);
})->with([
    'no file' => [null, 'No se encuentra el XML'],
    'cut in half' => ['<?xml version="1.0"?><DJ_PLAYLISTS><COLLECTION><TRACK Location="file://localhost/C:/a.mp3">', 'está mal formado'],
    'not XML' => ['esto no es XML', 'está mal formado'],
    'another XML' => ['<?xml version="1.0"?><library><song/></library>', 'no es una colección exportada de rekordbox'],
    'no collection' => ['<?xml version="1.0"?><DJ_PLAYLISTS><PLAYLISTS/></DJ_PLAYLISTS>', 'no es una colección exportada de rekordbox'],
]);

it('does not touch the XML', function () {
    $file = rekordboxXml([['path' => 'C:\a.mp3']]);
    $before = [md5_file($file), filemtime($file)];

    readTracks($file);
    clearstatcache();

    expect([md5_file($file), filemtime($file)])->toBe($before);
});
